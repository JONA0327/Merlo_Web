<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Bitácora de apartados: detecta lo que cambien las tareas automáticas.
Schedule::call(fn () => app(\App\Services\RegistroService::class)->capture(false, null, 'tarea automática'))->everyMinute()->name('registros:capturar');
// Envío programado de boletos: se prende/apaga y se ajusta la hora en Configuraciones.
Schedule::command('reservations:send-scheduled-tickets')->everyMinute()->withoutOverlapping(10);
Schedule::command('seat-holds:prune')->everyFiveMinutes();
// Liberación automática de asientos por transferencia sin pago: desactivada por el momento.
// Schedule::command('transfer-reservations:prune')->hourly();
Schedule::command('return-changes:void-expired')->daily();
Schedule::command('trips:activate-recurring')->dailyAt('00:05');
Schedule::command('guides:provision-recurring')->daily();
Schedule::call(fn () => \App\Models\LandingRoute::pruneExpired())->dailyAt('00:10')->name('trips:prune-expired');
// Envío automático de avisos un día antes: desactivado a petición — el cliente
// solo recibe su aviso en el momento de reservar (comando disponible a mano).
// Schedule::command('reservations:send-day-before-reminders')->dailyAt('09:00');
