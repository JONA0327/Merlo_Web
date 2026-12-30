<?php

use App\Models\Setting;
use App\Models\User;

test('superadmin can turn the scheduled send on and change its time', function () {
    $admin = User::factory()->create(['role' => User::ROLE_SUPERADMIN, 'email_verified_at' => now()]);

    $this->actingAs($admin)->put(route('admin.configuraciones.update'), [
        'return_resale_validity_hours' => 24,
        'scheduled_send_enabled' => '1',
        'scheduled_send_time' => '19:30',
    ])->assertSessionHasNoErrors();

    expect(Setting::current()->scheduled_send_enabled)->toBeTrue();
    expect(Setting::current()->scheduledSendTime())->toBe('19:30');

    $this->actingAs($admin)->get(route('admin.configuraciones'))->assertOk()->assertSee('19:30');
});

test('pending seats of today go out only from the configured time, once', function () {
    \Illuminate\Support\Sleep::fake();
    $this->travelTo(now()->setTime(17, 59));
    Setting::current()->update(['scheduled_send_enabled' => true, 'scheduled_send_time' => '18:00']);

    [$trip, $seats] = apartadoTrip('A', ['1', '2']);
    $trip->update(['day' => today()]);
    $today = apartadoRow($trip, $seats[0]);
    [$other, $otherSeats] = apartadoTrip('B', ['1']);
    $other->update(['day' => today()->addDay()]);
    $tomorrow = apartadoRow($other, $otherSeats[0]);

    $this->mock(\App\Services\EvolutionWhatsAppService::class, function ($mock) {
        $mock->shouldReceive('isConfigured')->andReturnTrue();
        $mock->shouldReceive('deliverGroup')->once()->andReturnTrue();
    });

    $this->artisan('reservations:send-scheduled-tickets')->assertSuccessful();
    expect($today->fresh()->reminder_sent_at)->toBeNull();

    $this->travelTo(now()->setTime(18, 0));
    $this->artisan('reservations:send-scheduled-tickets')->assertSuccessful();
    $this->artisan('reservations:send-scheduled-tickets')->assertSuccessful();

    expect($today->fresh()->reminder_sent_at)->not->toBeNull();
    expect($tomorrow->fresh()->reminder_sent_at)->toBeNull();
});

test('before the send time, opening or editing a trip does not message an unpaid seat', function () {
    Setting::current()->update(['scheduled_send_enabled' => true]);
    [$trip, $seats] = apartadoTrip('C', ['1']);
    $row = apartadoRow($trip, $seats[0]);

    $whatsapp = $this->mock(\App\Services\EvolutionWhatsAppService::class);
    $whatsapp->shouldNotReceive('deliverGroup');

    \App\Jobs\SendLinkedTicketNotification::dispatchSync($row->id);

    expect($row->fresh()->ticket_sent_at)->toBeNull();
});
