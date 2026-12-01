<?php

namespace App\Services;

use App\Models\BusUnit;
use App\Models\SeatReservation;
use App\Models\Setting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use RuntimeException;

/**
 * Talks to a self-hosted Evolution API instance
 * (https://github.com/EvolutionAPI/evolution-api) — a REST wrapper
 * around WhatsApp Web, as opposed to Meta's official Business Cloud
 * API. Connection details (URL/key/instance name) live in the
 * `settings` row, editable from /admin/whatsapp, where the admin also
 * scans the instance's QR code to link a real phone — no .env editing
 * or deploy needed to connect or reconnect.
 */
class EvolutionWhatsAppService
{
    private Setting $settings;

    /**
     * Pregunta de confirmación del regreso. Deslinda a la empresa: si el
     * cliente no confirma ni avisa a tiempo, el boleto de regreso se vence.
     */
    private const RETURN_CONFIRM_NOTICE = '❓ ¿Confirmas que regresas ese día? Responde a este mensaje para confirmar. Si no confirmas ni nos avisas a tiempo, tu boleto de regreso se vence y tendrías que comprar otro; la empresa no se hace responsable.';

    public function __construct()
    {
        $this->settings = Setting::current();
    }

    public function isConfigured(): bool
    {
        return $this->settings->evolutionConfigured();
    }

    /**
     * Create the configured instance on the Evolution API server if it
     * doesn't exist yet. Safe to call repeatedly — Evolution's own
     * /instance/create just errors on an existing name, which we treat
     * as "already there" rather than a failure.
     */
    public function ensureInstanceExists(): void
    {
        $this->assertConfigured();

        $response = $this->client()->post('/instance/create', [
            'instanceName' => $this->settings->evolution_instance,
            'qrcode' => true,
            'integration' => 'WHATSAPP-BAILEYS',
        ]);

        if ($response->failed() && ! $this->looksLikeAlreadyExists($response)) {
            Log::warning('Evolution API instance creation failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new RuntimeException('No se pudo crear la instancia en Evolution API (código '.$response->status().').');
        }
    }

    /**
     * Fetch a fresh QR code to scan. Returns a data URI ready for an
     * <img src="..."> (or null if the API's response shape didn't carry
     * one — e.g. the instance is already connected, nothing to scan).
     */
    public function fetchQrCode(): ?string
    {
        $this->assertConfigured();
        $this->ensureInstanceExists();

        $response = $this->client()->get('/instance/connect/'.$this->settings->evolution_instance);

        if ($response->failed()) {
            Log::warning('Evolution API QR fetch failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new RuntimeException('Evolution API no devolvió un código QR (código '.$response->status().').');
        }

        $data = $response->json();

        // Evolution's exact response shape has drifted across versions —
        // check every key it's been documented to use rather than
        // betting on one.
        $base64 = $data['base64']
            ?? $data['qrcode']['base64']
            ?? $data['qr']
            ?? null;

        if (! $base64) {
            return null;
        }

        return str_starts_with($base64, 'data:') ? $base64 : 'data:image/png;base64,'.$base64;
    }

    /**
     * Live connection state: 'open' (connected), 'connecting', 'close'
     * (not connected), or 'unknown' if the API's response didn't match
     * any recognized shape.
     */
    public function connectionState(): string
    {
        $this->assertConfigured();

        $response = $this->client()->get('/instance/connectionState/'.$this->settings->evolution_instance);

        if ($response->failed()) {
            return 'close';
        }

        $data = $response->json();
        $state = $data['instance']['state'] ?? $data['state'] ?? null;

        return in_array($state, ['open', 'connecting', 'close'], true) ? $state : 'unknown';
    }

    public function disconnect(): void
    {
        $this->assertConfigured();

        $response = $this->client()->delete('/instance/logout/'.$this->settings->evolution_instance);

        if ($response->failed()) {
            Log::warning('Evolution API disconnect failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new RuntimeException('No se pudo desconectar la instancia (código '.$response->status().').');
        }
    }

    /**
     * @throws RuntimeException when not configured, the customer has no
     *                           phone on file, or the API call itself fails —
     *                           callers decide how to degrade (see
     *                           AdminSeatReservationController::sendTicket()).
     */
    public function sendTicket(SeatReservation $reservation): void
    {
        $this->assertConfigured();

        $number = self::normalizePhone($reservation->customer_phone);
        if (! $number) {
            throw new RuntimeException('El cliente no tiene un número de WhatsApp registrado.');
        }

        $reservation->loadMissing(['landingRoute', 'seat']);
        $trip = $reservation->landingRoute;

        $checkinUrl = URL::route('admin.checkin.scan', ['code' => $reservation->ticket_code], true);
        $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=400x400&margin=10&data='.urlencode($checkinUrl);

        $response = $this->client()->post('/message/sendMedia/'.$this->settings->evolution_instance, [
            'number' => $number,
            'mediatype' => 'image',
            'mimetype' => 'image/png',
            'media' => $qrUrl,
            'fileName' => 'boleto-'.$reservation->ticket_code.'.png',
            'caption' => $this->buildCaption($reservation, $trip),
        ]);

        if ($response->failed()) {
            Log::warning('Evolution API WhatsApp send failed', [
                'reservation_id' => $reservation->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new RuntimeException('Evolution API respondió con error '.$response->status().'.');
        }
    }

    /**
     * Send a locally-generated image file (e.g. TicketImageService's
     * combined multi-seat JPG) — base64-encoded, since unlike the single
     * QR above (fetched from a public CDN URL) this file only exists on
     * this server's disk.
     */
    public function sendImageFile(string $phone, string $imagePath, string $caption, string $fileName): void
    {
        $this->assertConfigured();

        $number = self::normalizePhone($phone);
        if (! $number) {
            throw new RuntimeException('El cliente no tiene un número de WhatsApp registrado.');
        }

        $mimeType = mime_content_type($imagePath) ?: 'image/jpeg';
        $base64 = base64_encode(file_get_contents($imagePath));

        $response = $this->client()->post('/message/sendMedia/'.$this->settings->evolution_instance, [
            'number' => $number,
            'mediatype' => 'image',
            'mimetype' => $mimeType,
            'media' => $base64,
            'fileName' => $fileName,
            'caption' => $caption,
        ]);

        if ($response->failed()) {
            Log::warning('Evolution API WhatsApp combined-image send failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new RuntimeException('Evolution API respondió con error '.$response->status().'.');
        }
    }

    /**
     * Sends a whole apartado group as ONE WhatsApp message: the single-QR
     * flow for one seat, or TicketImageService's combined multi-ticket
     * image for several. Single source of truth — was duplicated across
     * AdminSeatReservationController, AdminPaymentController and (now)
     * the queued SendLinkedGuideTicket job, all three needing exactly
     * this "send the real, paid-for ticket(s)" behavior. Returns whether
     * it actually went out; callers decide what to do on failure (leave
     * the apartado pending so it can be retried).
     */
    public function sendGroupTicket(Collection $group, TicketImageService $ticketImages): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $first = $group->first();

        if ($group->count() === 1) {
            try {
                $this->sendTicket($first);

                return true;
            } catch (\Throwable $e) {
                Log::warning('Apartado WhatsApp send failed for reservation '.$first->id.': '.$e->getMessage());

                return false;
            }
        }

        $imagePath = null;

        try {
            $imagePath = $ticketImages->buildCombinedImage($group);
            $this->sendImageFile(
                $first->customer_phone,
                $imagePath,
                $this->buildGroupCaption($group),
                'boletos-merlo-'.$first->id.'.jpg'
            );

            return true;
        } catch (\Throwable $e) {
            Log::warning('Combined apartado WhatsApp send failed for group '.$first->id.': '.$e->getMessage());

            return false;
        } finally {
            if ($imagePath && file_exists($imagePath)) {
                @unlink($imagePath);
            }
        }
    }

    /**
     * The one delivery rule for an apartado group: seats already paid get
     * the real ticket (QR); the rest get the "reservado" notice with their
     * payment method. Stamps status/ticket_sent_at only on what actually
     * went out. True when everything that should have gone out did.
     */
    public function deliverGroup(Collection $group, TicketImageService $ticketImages): bool
    {
        [$paid, $unpaid] = $group->partition(fn (SeatReservation $r) => $r->isPaymentCompleted());
        $ok = true;

        if ($unpaid->isNotEmpty()) {
            try {
                $this->sendReservationNotice($unpaid->values());
                SeatReservation::whereIn('id', $unpaid->pluck('id'))->update(['ticket_sent_at' => now()]);
            } catch (\Throwable $e) {
                Log::warning('Reservation notice failed for reservation '.$unpaid->first()->id.': '.$e->getMessage());
                $ok = false;
            }
        }

        if ($paid->isNotEmpty()) {
            if ($this->sendGroupTicket($paid->values(), $ticketImages)) {
                SeatReservation::whereIn('id', $paid->pluck('id'))->update([
                    'status' => SeatReservation::STATUS_SENT,
                    'ticket_sent_at' => now(),
                ]);
            } else {
                $ok = false;
            }
        }

        return $ok;
    }

    /**
     * Caption for the combined multi-seat ticket image sent by
     * sendGroupTicket() — every seat in the group shares the same trip
     * type and trip (store() applies it uniformly), so the first
     * reservation's legend applies to the whole group.
     */
    private function buildGroupCaption(Collection $group): string
    {
        $first = $group->first();
        $trip = $first->landingRoute;
        $lead = $group->first(fn (SeatReservation $r) => ! $r->isReturnLeg()) ?? $first;
        $seats = $group->map(fn (SeatReservation $r) => $r->seat?->label ?? '—')->implode(', ');
        $legend = $group->flatMap(fn (SeatReservation $r) => $r->boardingLegendLines())->unique()->map(fn ($line) => "📍 *{$line}*")->implode("\n");
        // Total across every seat — for an "especial" mancuerna that's
        // the mancuerna price (each seat only carries its share).
        $total = $group->sum(fn (SeatReservation $r) => (float) $r->unit_price);
        $unitName = $trip->busUnit->name ?? '—';

        return "*MERLO Transportes* 🚌\n\n"
            ."Hola {$first->customer_display_name}, aquí tienen tus {$group->count()} boletos:\n\n"
            ."*{$lead->route_label}*\n"
            ."🚍 Unidad: *{$unitName}*\n"
            ."💺 Asientos: {$seats}\n"
            .'💵 Total: $'.number_format($total, 2)." MXN\n"
            .'💳 Pago: '.$group->map(fn (SeatReservation $r) => $r->payment_method_label)->unique()->implode(', ')." (pagado)\n\n"
            .($legend ? $legend."\n\n" : '')
            .'Todos tus códigos QR están en esta imagen — muéstrala completa al abordar.';
    }

    /**
     * Plain-text "your seat is reserved" notice — no QR, no image.
     * Used for apartados with no payment confirmed yet (the QR is only
     * generated when an admin later confirms the payment). Failure mode
     * matches sendTicket() so the caller's existing "couldn't send
     * WhatsApp" UX keeps working.
     *
     * @param  Collection<int, SeatReservation>  $group  every seat in this apartado (a "mancuerna" is 2+ rows, not 1)
     *
     * @throws RuntimeException when not configured, the customer has no
     *                         phone on file, or the API call itself fails.
     */
    public function sendReservationNotice(Collection $group, bool $updated = false): void
    {
        $this->assertConfigured();

        $first = $group->first();
        $number = self::normalizePhone($first->customer_phone);
        if (! $number) {
            throw new RuntimeException('El cliente no tiene un número de WhatsApp registrado.');
        }

        // outboundRouteInfo() resolves this reservation's own from/to/
        // bus_unit_id whether it already has a real trip OR is still
        // staged in a Guía (landing_route_id null) — this notice goes
        // out the moment a Guía apartado is created, well before any
        // real trip exists, so $first->landingRoute can't be assumed.
        $group->each->loadMissing(['landingRoute', 'tripGuide', 'seat']);
        $route = $first->outboundRouteInfo();
        // Reversed only when every seat of the notice is a return ticket.
        $lead = $group->first(fn (SeatReservation $r) => ! $r->isReturnLeg()) ?? $first;
        $departureDay = $first->landing_route_id !== null ? $first->landingRoute?->day : $first->travel_date;

        // Use locals so the double quotes don't have to nest nullsafe +
        // null-coalescing inside an interpolation expression — the parser
        // sometimes gets confused by `?-> ... ??` directly inside `{}`.
        $departureDate = $departureDay?->toSpanishWeekdayDate() ?? '—';
        $unitName = BusUnit::find($route['bus_unit_id'])?->name ?? '—';
        $seatLabels = $group->map(fn (SeatReservation $r) => $r->seat?->label ?? '—')->implode(', ');
        // Every seat in a group ("mancuerna" or otherwise) is charged its
        // own unit_price — the total owed is the sum across all of them,
        // not just the root row's.
        $total = $group->sum(fn (SeatReservation $r) => (float) $r->unit_price);
        // Payment can differ per seat — name each seat's method when it does.
        $methodLabels = $group->map(fn (SeatReservation $r) => $r->payment_method_label)->unique();
        $methodLabel = $methodLabels->count() === 1
            ? $methodLabels->first()
            : $group->map(fn (SeatReservation $r) => ($r->seat?->label ?? '—').': '.$r->payment_method_label)->implode(', ');

        $rescheduled = $group->every(fn (SeatReservation $r) => $r->isRescheduledRoundTripReturn());

        $lines = [
            '*MERLO Transportes* 🚌',
            '',
            $rescheduled
                ? "Hola {$first->customer_display_name}, tu regreso cambió:"
                : "Hola {$first->customer_display_name}, tu apartado fue ".($updated ? 'actualizado' : 'registrado').':',
            '',
            "*{$lead->route_label}*",
            ($rescheduled ? '🔁 Regreso: *' : '📅 Salida: *').$departureDate.'*',
            "🚍 Unidad: *{$unitName}*",
        ];

        // Categorías distintas en el mismo aviso (ej. 2 redondos y 1 de ida):
        // asientos separados por categoría.
        $byType = $group->groupBy(fn (SeatReservation $r) => $r->trip_type_label);
        if ($byType->count() > 1) {
            foreach ($byType as $typeLabel => $rows) {
                $labels = $rows->map(fn (SeatReservation $r) => $r->seat?->label ?? '—')->implode(', ');
                $lines[] = "💺 {$typeLabel}: {$labels}";
            }
        } else {
            $lines[] = "🏷️ Tipo: ".$byType->keys()->first();
            $lines[] = ($group->count() > 1 ? '💺 Asientos: ' : '💺 Asiento: ').$seatLabels;
        }

        // Abono: the customer already paid part of it — only send what's left.
        $abono = min($total, (float) $group->sum(fn (SeatReservation $r) => (float) $r->abono));
        if ($abono > 0) {
            $lines[] = "💵 Total: \$".number_format($total, 2)." MXN";
            $lines[] = "✅ Abonado: \$".number_format($abono, 2)." MXN";
            $lines[] = "💵 Resta por pagar: \$".number_format($total - $abono, 2)." MXN";
        } else {
            $lines[] = "💵 A pagar: \$".number_format($total, 2)." MXN";
        }

        // Boarding-point instructions — the customer should know where
        // to show up even before the real ticket (with QR) exists.
        foreach ($group->flatMap(fn (SeatReservation $r) => $r->boardingLegendLines())->unique() as $legendLine) {
            $lines[] = "📍 *{$legendLine}*";
        }

        $lines[] = '';
        $lines[] = "🟡 *RESERVADO — {$methodLabel}*";
        $lines[] = 'Tu pasaje se paga a la hora de abordar.';

        // Solo redondos/especiales (los de ida no llevan regreso: si regresan es
        // un boleto aparte). Regreso ya reservado (boleto ligado a estos asientos):
        // se avisa en el mismo mensaje y se pide confirmar la fecha.
        $returnDates = SeatReservation::query()
            ->whereIn('source_reservation_id', $group->filter->needsBothLegs()->pluck('id'))
            ->where('leg', SeatReservation::LEG_RETURN)
            ->with('landingRoute')
            ->get()
            ->map(fn (SeatReservation $r) => $r->landing_route_id !== null ? $r->landingRoute?->day : $r->travel_date)
            ->filter()
            ->unique(fn ($d) => $d->toDateString())
            ->sortBy(fn ($d) => $d->toDateString())
            // Se agenda por día de salida; al cliente se le avisa el día siguiente.
            ->map(fn ($d) => $d->copy()->addDay()->toSpanishWeekdayDate());

        if ($rescheduled) {
            $lines[] = '';
            $lines[] = self::RETURN_CONFIRM_NOTICE;
        }

        if ($returnDates->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '🔁 Tu regreso quedó reservado para el *'.$returnDates->implode(', ').'*.';
            $lines[] = self::RETURN_CONFIRM_NOTICE;
        }

        $response = $this->client()->post('/message/sendText/'.$this->settings->evolution_instance, [
            'number' => $number,
            'text' => implode("\n", $lines),
        ]);

        if ($response->failed()) {
            Log::warning('Evolution API WhatsApp reservation notice failed', [
                'reservation_id' => $first->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new RuntimeException('Evolution API respondió con error '.$response->status().'.');
        }
    }

    /**
     * "We changed your seat": tells the customer which seat they had and
     * which one they have now (whole apartado listed when it has several
     * seats). Plain text, like the reservation notice.
     *
     * @param  Collection<int, SeatReservation>  $group  every seat of the apartado, AFTER the change
     *
     * @throws RuntimeException when not configured, no phone on file, or the API call fails.
     */
    public function sendSeatChangeNotice(Collection $group, string $fromLabel, string $toLabel): void
    {
        $this->assertConfigured();

        $first = $group->first();
        $number = self::normalizePhone($first->customer_phone);
        if (! $number) {
            throw new RuntimeException('El cliente no tiene un número de WhatsApp registrado.');
        }

        $group->each->loadMissing(['landingRoute', 'tripGuide', 'seat']);
        $route = $first->outboundRouteInfo();
        // Reversed only when every seat of the notice is a return ticket.
        $lead = $group->first(fn (SeatReservation $r) => ! $r->isReturnLeg()) ?? $first;
        $departureDay = $first->landing_route_id !== null ? $first->landingRoute?->day : $first->travel_date;
        $departureDate = $departureDay?->toSpanishWeekdayDate() ?? '—';
        $unitName = BusUnit::find($route['bus_unit_id'])?->name ?? '—';

        $lines = [
            '*MERLO Transportes* 🚌',
            '',
            "Hola {$first->customer_display_name}, cambiamos tu asiento:",
            '',
            "*{$lead->route_label}*",
            ($first->isReturnLeg() ? '🔁 Regreso: *' : '📅 Salida: *').$departureDate.'*',
            "🚍 Unidad: *{$unitName}*",
            "💺 Antes: *{$fromLabel}*",
            "💺 Ahora: *{$toLabel}*",
        ];

        if ($group->count() > 1) {
            $lines[] = '💺 Tus asientos: '.$group->map(fn (SeatReservation $r) => $r->seat?->label ?? '—')->implode(', ');
        }

        foreach ($group->flatMap(fn (SeatReservation $r) => $r->boardingLegendLines())->unique() as $legendLine) {
            $lines[] = "📍 *{$legendLine}*";
        }

        $response = $this->client()->post('/message/sendText/'.$this->settings->evolution_instance, [
            'number' => $number,
            'text' => implode("\n", $lines),
        ]);

        if ($response->failed()) {
            Log::warning('Evolution API WhatsApp seat change notice failed', [
                'reservation_id' => $first->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new RuntimeException('Evolution API respondió con error '.$response->status().'.');
        }
    }

    /**
     * Paquetería registration notice — plain text, same sendText pattern
     * as sendReservationNotice() above. $folioRangeLabel is already
     * formatted (e.g. "F-000101 a F-000105" or just "F-000101" for qty=1).
     *
     * @throws RuntimeException when not configured, the phone is invalid,
     *                         or the API call itself fails.
     */
    public function sendPackageRegistration(string $phone, string $customerName, string $folioRangeLabel, int $qty): void
    {
        $this->assertConfigured();

        $number = self::normalizePhone($phone);
        if (! $number) {
            throw new RuntimeException('El teléfono del cliente no es válido.');
        }

        $lines = [
            '*MERLO Transportes* 📦',
            '',
            "Hola {$customerName}, tu".($qty > 1 ? 's' : '')." paquete".($qty > 1 ? 's' : '')." quedó registrado:",
            '',
            '🏷️ Folio'.($qty > 1 ? 's' : '').": *{$folioRangeLabel}*",
            "📦 Cantidad: {$qty}",
            '',
            'Guarda este mensaje como comprobante.',
        ];

        $response = $this->client()->post('/message/sendText/'.$this->settings->evolution_instance, [
            'number' => $number,
            'text' => implode("\n", $lines),
        ]);

        if ($response->failed()) {
            Log::warning('Evolution API WhatsApp package registration notice failed', [
                'folio_range' => $folioRangeLabel,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new RuntimeException('Evolution API respondió con error '.$response->status().'.');
        }
    }

    /**
     * Aviso de entrega: qué folios se entregaron, cuáles siguen pendientes de
     * entregar y cuánto se cobró / queda por pagar.
     *
     * @throws RuntimeException when not configured, the phone is invalid,
     *                         or the API call itself fails.
     */
    public function sendPackageDelivery(string $phone, string $customerName, string $deliveredFolios, string $pendingFolios, float $paidNow, float $pendingMoney): void
    {
        $this->assertConfigured();

        $number = self::normalizePhone($phone);
        if (! $number) {
            throw new RuntimeException('El teléfono del cliente no es válido.');
        }

        $lines = ['*MERLO Transportes* 📦', '', "Hola {$customerName}, te confirmamos la entrega:", '', "✅ Entregado: *{$deliveredFolios}*"];

        if ($pendingFolios !== '') {
            $lines[] = "⏳ Pendiente por entregar: *{$pendingFolios}*";
        }
        if ($paidNow > 0) {
            $lines[] = '💵 Cobrado hoy: $'.number_format($paidNow, 2).' MXN';
        }
        if ($pendingMoney > 0) {
            $lines[] = '⚠️ Saldo pendiente de pago: $'.number_format($pendingMoney, 2).' MXN';
        }

        $response = $this->client()->post('/message/sendText/'.$this->settings->evolution_instance, [
            'number' => $number,
            'text' => implode("\n", $lines),
        ]);

        if ($response->failed()) {
            Log::warning('Evolution API WhatsApp package delivery notice failed', [
                'folios' => $deliveredFolios,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new RuntimeException('Evolution API respondió con error '.$response->status().'.');
        }
    }

    /**
     * Digits only, with the Mexico country code (52) auto-prefixed on a
     * plain 10-digit local number — the near-universal shape a Merlo
     * admin types into the apartado form. A number already longer than
     * 10 digits is assumed to already carry its own country code and is
     * left untouched.
     */
    public static function normalizePhone(?string $raw): ?string
    {
        if (! $raw) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $raw);
        if ($digits === '') {
            return null;
        }

        if (strlen($digits) === 10) {
            $digits = '52'.$digits;
        }

        return $digits;
    }

    private function assertConfigured(): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Evolution API no está configurada. Completa la URL, la apikey y el nombre de instancia en Administración → WhatsApp.');
        }
    }

    private function client(): PendingRequest
    {
        return Http::withHeaders(['apikey' => $this->settings->evolution_api_key])
            ->baseUrl(rtrim((string) $this->settings->evolution_api_url, '/'))
            ->timeout(20);
    }

    /**
     * Evolution returns a 403/409-ish error (exact code varies by
     * version) when the instance name is already taken — that's a
     * success for our purposes (ensureInstanceExists is idempotent), so
     * we sniff the error body for the telltale wording instead of
     * treating it as a real failure.
     */
    private function looksLikeAlreadyExists($response): bool
    {
        $body = strtolower((string) $response->body());

        return str_contains($body, 'already in use')
            || str_contains($body, 'already exists')
            || str_contains($body, 'ya existe');
    }

    private function buildCaption(SeatReservation $reservation, $trip): string
    {
        $returnDate = $trip->return_date?->toSpanishWeekdayDate() ?? '—';
        $tripDate = $reservation->isReturnLeg() ? $returnDate : ($trip->day?->toSpanishWeekdayDate() ?? '—');
        $unitName = $trip->busUnit->name ?? '—';
        $seat = $reservation->seat?->label ?? '—';
        $price = $reservation->unit_price ? $reservation->display_price_label : '—';
        $rescheduled = $reservation->isRescheduledRoundTripReturn();
        $legLabel = $reservation->isReturnLeg() ? 'regreso' : ($reservation->needsBothLegs() ? 'salida y tu regreso' : 'subida al autobús');

        $lines = [
            '*MERLO Transportes* 🚌',
            '',
            $rescheduled
                ? "Hola {$reservation->customer_display_name}, tu regreso cambió. Este es tu boleto:"
                : "Hola {$reservation->customer_display_name}, este es tu boleto:",
            '',
            "*{$reservation->route_label}*",
            ($rescheduled ? '🔁 Regreso: *' : '📅 Salida: *').$tripDate.'*',
            "🚍 Unidad: *{$unitName}*",
            "🏷️ Tipo: {$reservation->trip_type_label}",
        ];

        if ($reservation->needsBothLegs()) {
            $lines[] = "🔁 Regreso: *{$returnDate}*";
        }

        $lines[] = "💺 Asiento: {$seat}";
        $lines[] = "💵 Precio: {$price}";
        $lines[] = "💳 Pago: {$reservation->payment_method_label} (pagado)";

        $legendLines = $reservation->boardingLegendLines();
        if (! empty($legendLines)) {
            $lines[] = '';
            foreach ($legendLines as $legendLine) {
                $lines[] = "📍 *{$legendLine}*";
            }
        }

        $lines[] = '';
        $lines[] = "Muestra el código QR de esta imagen al abordar — el operador lo escanea para registrar tu {$legLabel}.";
        $lines[] = 'Si no escanea, dicta este código:';
        $lines[] = "```{$reservation->ticket_code}```";

        if ($rescheduled) {
            $lines[] = '';
            $lines[] = self::RETURN_CONFIRM_NOTICE;
        }

        if ($reservation->notes) {
            $lines[] = '';
            $lines[] = "📝 {$reservation->notes}";
        }

        return implode("\n", $lines);
    }
}
