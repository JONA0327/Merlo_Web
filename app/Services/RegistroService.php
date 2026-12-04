<?php

namespace App\Services;

use App\Models\LandingRoute;
use App\Models\TripGuide;
use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Bitácora de apartados en una base APARTE (conexión "registros", SQLite).
 * capture() compara los apartados actuales con lo último registrado y anota
 * altas, cambios, movimientos y cancelaciones, agrupados por guía y por día.
 * Lo que cambia sin una acción de una persona (tarea automática o solo abrir
 * una pantalla) queda como advertencia que el administrador puede restaurar.
 */
class RegistroService
{
    /** Si cambia alguno de estos, el boleto "ya no coincide". */
    private const KEY_FIELDS = ['cliente', 'telefono', 'fecha', 'ruta_par', 'asiento', 'tramo', 'tipo'];

    private const INFO_FIELDS = ['en_viaje', 'pago', 'precio', 'abono'];

    private function db(): Connection
    {
        $path = config('database.connections.registros.database');
        if ($path !== ':memory:' && ! is_file($path)) {
            @mkdir(dirname($path), 0775, true);
            touch($path);
            @chmod($path, 0664);
        }

        $db = DB::connection('registros');
        $schema = $db->getSchemaBuilder();

        if (! $schema->hasTable('movimientos')) {
            $schema->create('estado', function (Blueprint $t) {
                $t->unsignedBigInteger('reservation_id')->primary();
                $t->string('fecha')->index();
                $t->text('datos');
            });
            $schema->create('movimientos', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('reservation_id')->index();
                $t->string('fecha')->index();
                $t->string('guia');
                $t->string('accion');
                $t->text('antes')->nullable();
                $t->text('despues')->nullable();
                $t->string('usuario')->nullable();
                $t->string('origen')->nullable();
                $t->boolean('conflicto')->default(false)->index();
                $t->string('resolucion')->nullable();
                $t->string('resuelto_por')->nullable();
                $t->string('resuelto_at')->nullable();
                $t->string('creado_at');
            });
        }

        return $db;
    }

    /** @param  bool  $manual  true cuando una persona pidió el cambio (no es una tarea automática). */
    public function capture(bool $manual, ?string $usuario = null, ?string $origen = null): int
    {
        // En pruebas (:memory:) el candado va al temporal, para no dejar archivos de otro usuario.
        $path = config('database.connections.registros.database');
        $lock = fopen($path === ':memory:' ? sys_get_temp_dir().'/registros-test.lock' : dirname($path).'.lock', 'c');
        flock($lock, LOCK_EX);

        try {
            $db = $this->db();

            return $db->transaction(function () use ($db, $manual, $usuario, $origen) {
                $since = today()->subDay()->toDateString();
                $current = $this->snapshots($since);
                $known = $db->table('estado')->get()->keyBy('reservation_id');
                // La primera lectura es la línea base: no son "altas".
                $baseline = $known->isEmpty() && ! $db->table('movimientos')->exists();

                // Registrados que ya no salen en la ventana: se movieron a otra fecha o se borraron.
                $outside = $known->keys()->diff($current->keys());
                $moved = $this->snapshots(null, $outside->all());
                $count = 0;

                foreach ($current->union($moved) as $id => $now) {
                    $before = isset($known[$id]) ? json_decode($known[$id]->datos, true) : null;
                    $db->table('estado')->updateOrInsert(['reservation_id' => $id], ['fecha' => $now['fecha'], 'datos' => json_encode($now)]);

                    if ($baseline) {
                        continue;
                    }

                    if ($before === null) {
                        $this->log($db, $id, 'alta', null, $now, $usuario, $origen, false);
                        $count++;

                        continue;
                    }

                    $key = $this->differs($before, $now, self::KEY_FIELDS);
                    if (! $key && ! $this->differs($before, $now, self::INFO_FIELDS)) {
                        continue;
                    }

                    $unlinked = $before['en_viaje'] && ! $now['en_viaje'];
                    $action = $key || $before['en_viaje'] !== $now['en_viaje'] ? 'movimiento' : 'cambio';
                    $this->log($db, $id, $action, $before, $now, $usuario, $origen, ! $manual && ($key || $unlinked));
                    $count++;
                }

                foreach ($outside->diff($moved->keys()) as $id) {
                    $before = json_decode($known[$id]->datos, true);
                    $db->table('estado')->where('reservation_id', $id)->delete();
                    // Una fecha ya pasada que se limpia no es un problema.
                    $this->log($db, $id, 'cancelacion', $before, null, $usuario, $origen, ! $manual && $before['fecha'] >= $since);
                    $count++;
                }

                return $count;
            });
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** Apartados actuales, desde $since o por id. */
    private function snapshots(?string $since, array $ids = []): Collection
    {
        if ($since === null && $ids === []) {
            return collect();
        }

        $query = DB::table('seat_reservations as r')
            ->leftJoin('landing_routes as l', 'l.id', '=', 'r.landing_route_id')
            ->leftJoin('trip_guides as g', 'g.id', '=', 'r.trip_guide_id')
            ->leftJoin('bus_unit_seats as s', 's.id', '=', 'r.bus_unit_seat_id')
            ->where(fn ($q) => $q->whereNotNull('r.customer_name')->orWhereNotNull('r.customer_email'))
            ->select('r.*', 's.label as _seat', 'l.day as _day', 'l.from as _lfrom', 'l.to as _lto', 'g.from as _gfrom', 'g.to as _gto');

        $since !== null
            ? $query->whereRaw('coalesce(l.day, r.travel_date) >= ?', [$since])
            : $query->whereIn('r.id', $ids);

        return $query->get()->mapWithKeys(function ($row) {
            $raw = array_filter((array) $row, fn ($k) => ! str_starts_with($k, '_'), ARRAY_FILTER_USE_KEY);
            $from = $row->_gfrom ?? $row->_lfrom;
            $to = $row->_gto ?? $row->_lto;
            // Un regreso puede ligarse al viaje en sentido contrario: se compara sin importar el sentido.
            $pair = [(string) $from, (string) $to];
            sort($pair);

            return [(int) $row->id => [
                'cliente' => $row->customer_name ?? $row->customer_email,
                'telefono' => $row->customer_phone,
                'fecha' => substr((string) ($row->_day ?? $row->travel_date), 0, 10),
                'guia' => ($from ?? '—').' → '.($to ?? '—'),
                'ruta_par' => implode(' | ', $pair),
                'asiento' => $row->_seat,
                'tramo' => $row->leg === 'return' ? 'regreso' : 'ida',
                'tipo' => $row->trip_type,
                'en_viaje' => $row->landing_route_id !== null,
                'pago' => $row->payment_status,
                'precio' => (float) $row->unit_price,
                'abono' => (float) $row->abono,
                'fila' => $raw,
            ]];
        });
    }

    private function differs(array $a, array $b, array $fields): bool
    {
        foreach ($fields as $field) {
            if (($a[$field] ?? null) != ($b[$field] ?? null)) {
                return true;
            }
        }

        return false;
    }

    private function log(Connection $db, int $id, string $accion, ?array $antes, ?array $despues, ?string $usuario, ?string $origen, bool $conflicto): void
    {
        $ref = $antes ?? $despues;

        $db->table('movimientos')->insert([
            'reservation_id' => $id,
            'fecha' => $ref['fecha'],
            'guia' => $ref['guia'],
            'accion' => $accion,
            'antes' => $antes ? json_encode($antes) : null,
            'despues' => $despues ? json_encode($despues) : null,
            'usuario' => $usuario,
            'origen' => $origen,
            'conflicto' => $conflicto,
            'creado_at' => now()->toDateTimeString(),
        ]);
    }

    public function warnings(): Collection
    {
        return $this->decode($this->db()->table('movimientos')->where('conflicto', true)->whereNull('resuelto_at')->orderByDesc('id')->get());
    }

    /** Historial de un día (el día del viaje), incluyendo lo que salió hacia otra fecha. */
    public function history(string $fecha): Collection
    {
        return $this->decode($this->db()->table('movimientos')->where('fecha', $fecha)->orderByDesc('id')->get());
    }

    private function decode(Collection $rows): Collection
    {
        return $rows->each(function ($m) {
            $m->antes = $m->antes ? json_decode($m->antes, true) : null;
            $m->despues = $m->despues ? json_decode($m->despues, true) : null;
        });
    }

    /** Apartados que siguen solo en la guía aunque su viaje ya está abierto. */
    public function stranded(): Collection
    {
        $pending = $this->snapshots(today()->toDateString())->where('en_viaje', false);

        return LandingRoute::query()->whereDate('day', '>=', today())->get()
            ->map(function (LandingRoute $trip) use ($pending) {
                $pair = [$trip->from, $trip->to];
                sort($pair);
                $rows = $pending->where('fecha', $trip->day->toDateString())->where('ruta_par', implode(' | ', $pair))
                    // Una ida solo va en un viaje de su mismo sentido.
                    ->filter(fn ($r) => $r['tramo'] === 'regreso' || $r['guia'] === $trip->from.' → '.$trip->to);

                return ['trip' => $trip, 'rows' => $rows];
            })
            ->filter(fn ($item) => $item['rows']->isNotEmpty())
            ->values();
    }

    public function sync(LandingRoute $trip): array
    {
        return TripGuide::linkTrip($trip);
    }

    /** Regresa el apartado a como estaba antes del movimiento. */
    public function restore(int $movementId, string $usuario): void
    {
        $this->capture(false, null, 'revisión previa a restaurar');

        $db = $this->db();
        $movement = $db->table('movimientos')->find($movementId);
        if (! $movement || ! $movement->antes || $movement->resuelto_at) {
            throw new RuntimeException('Ese registro ya no se puede restaurar.');
        }

        $row = json_decode($movement->antes, true)['fila'];

        DB::transaction(function () use ($movement, $row) {
            $exists = DB::table('seat_reservations')->where('id', $movement->reservation_id)->lockForUpdate()->exists();
            if ($movement->accion === 'cancelacion' && $exists) {
                throw new RuntimeException('El apartado ya existe en la base.');
            }
            if ($movement->accion !== 'cancelacion' && ! $exists) {
                throw new RuntimeException('El apartado ya no existe; restáuralo desde su cancelación.');
            }

            if ($row['landing_route_id'] && ! LandingRoute::whereKey($row['landing_route_id'])->exists()) {
                throw new RuntimeException('El viaje original ya no existe.');
            }

            $taken = DB::table('seat_reservations')
                ->where('id', '!=', $movement->reservation_id)
                ->where('bus_unit_seat_id', $row['bus_unit_seat_id'])
                ->where('leg', $row['leg'])
                ->where(function ($q) use ($row) {
                    $row['landing_route_id']
                        ? $q->where('landing_route_id', $row['landing_route_id'])
                        : $q->whereNull('landing_route_id')->where('trip_guide_id', $row['trip_guide_id'])
                            ->whereDate('travel_date', Carbon::parse($row['travel_date']));
                })
                ->value('customer_name');
            if ($taken !== null) {
                throw new RuntimeException("El asiento ya lo ocupa {$taken}. Muévelo primero.");
            }

            // Ligas a otros boletos que ya no existen se dejan vacías.
            foreach (['source_reservation_id', 'return_changed_to_reservation_id', 'resold_return_reservation_id'] as $link) {
                if (! empty($row[$link]) && ! DB::table('seat_reservations')->where('id', $row[$link])->exists()) {
                    $row[$link] = null;
                }
            }

            if ($movement->accion === 'cancelacion') {
                DB::table('seat_reservations')->insert($row);
            } else {
                DB::table('seat_reservations')->where('id', $movement->reservation_id)->update(array_intersect_key($row, array_flip([
                    'landing_route_id', 'trip_guide_id', 'travel_date', 'bus_unit_seat_id', 'leg', 'trip_type',
                    'customer_name', 'customer_email', 'customer_phone',
                ])));
            }
        });

        $this->resolve($movementId, 'restaurado', $usuario);
        $this->capture(true, $usuario, 'restauración');
    }

    public function resolve(int $movementId, string $resolucion, string $usuario): void
    {
        $this->db()->table('movimientos')->where('id', $movementId)->whereNull('resuelto_at')->update([
            'resolucion' => $resolucion,
            'resuelto_por' => $usuario,
            'resuelto_at' => now()->toDateTimeString(),
        ]);
    }
}
