<?php

use App\Models\BusUnit;
use App\Models\BusUnitSeat;
use App\Models\LandingRoute;
use App\Models\SeatReservation;
use App\Models\User;
use App\Services\RegistroService;
use Illuminate\Support\Facades\DB;

function registroApartado(): SeatReservation
{
    $bus = BusUnit::create(['name' => 'Bus Registro']);
    $seat = BusUnitSeat::create(['bus_unit_id' => $bus->id, 'label' => '7', 'type' => 'normal', 'pos_x' => 0, 'pos_y' => 0]);
    $trip = LandingRoute::create([
        'from' => 'SLP', 'to' => 'CDMX', 'duration' => '1h', 'price' => '$1', 'available_seats' => 9,
        'bus_unit_id' => $bus->id, 'is_active' => true, 'day' => now()->addDays(3)->toDateString(),
    ]);

    return SeatReservation::create([
        'landing_route_id' => $trip->id, 'bus_unit_seat_id' => $seat->id, 'customer_name' => 'ANA',
        'trip_type' => 'one_way', 'status' => 'pending', 'payment_status' => 'pending',
    ]);
}

beforeEach(fn () => DB::purge('registros'));

test('una desaparición automática genera advertencia y se puede restaurar', function () {
    $registros = app(RegistroService::class);
    $reservation = registroApartado();
    $registros->capture(false);

    DB::table('seat_reservations')->where('id', $reservation->id)->delete();
    $registros->capture(false);

    $warning = $registros->warnings()->sole();
    expect($warning->accion)->toBe('cancelacion');

    $registros->restore($warning->id, 'Admin');

    expect(SeatReservation::find($reservation->id)?->customer_name)->toBe('ANA')
        ->and($registros->warnings())->toBeEmpty();
});

test('una cancelación hecha por una persona se registra sin advertencia', function () {
    $registros = app(RegistroService::class);
    $reservation = registroApartado();
    $registros->capture(false);

    $reservation->delete();
    $registros->capture(true, 'Admin');

    expect($registros->warnings())->toBeEmpty()
        ->and($registros->history(now()->addDays(3)->toDateString())->sole()->accion)->toBe('cancelacion');
});

test('no restaura encima de un asiento ocupado', function () {
    $registros = app(RegistroService::class);
    $reservation = registroApartado();
    $registros->capture(false);

    $copy = $reservation->replicate(['ticket_code']);
    $reservation->delete();
    $copy->customer_name = 'LUIS';
    $copy->save();
    $registros->capture(false);

    $warning = $registros->warnings()->firstWhere('accion', 'cancelacion');

    expect(fn () => $registros->restore($warning->id, 'Admin'))->toThrow(RuntimeException::class, 'LUIS');
});

test('el administrador ve la pantalla de registros', function () {
    $admin = User::factory()->create(['role' => User::ROLE_SUPERADMIN, 'email_verified_at' => now()]);

    $this->actingAs($admin)->get(route('admin.registros.index'))->assertOk()->assertSee('Advertencias');
});
