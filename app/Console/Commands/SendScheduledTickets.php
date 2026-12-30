<?php

namespace App\Console\Commands;

use App\Models\SeatReservation;
use App\Models\Setting;
use App\Services\EvolutionWhatsAppService;
use App\Services\TicketImageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;

/**
 * Envío programado (Configuraciones): a partir de la hora elegida manda lo
 * pendiente de las guías / viajes con fecha de HOY. Corre cada minuto, así
 * que lo que se reserve después de esa hora sale en la siguiente corrida.
 *
 * Envía en tandas cortas y espaciadas, sin cola, para no saturar WhatsApp.
 */
class SendScheduledTickets extends Command
{
    private const GROUPS_PER_RUN = 6;

    protected $signature = 'reservations:send-scheduled-tickets';

    protected $description = 'Manda a la hora configurada los boletos/avisos pendientes de las reservaciones de hoy';

    public function handle(EvolutionWhatsAppService $whatsapp, TicketImageService $ticketImages): void
    {
        $setting = Setting::current();

        if (! $setting->scheduled_send_enabled
            || now()->format('H:i') < $setting->scheduledSendTime()
            || ! $whatsapp->isConfigured()) {
            return;
        }

        $today = now()->toDateString();

        // ticket_sent_at / reminder_sent_at vacíos = todavía no se le manda nada.
        $pending = SeatReservation::whereNull('ticket_sent_at')
            ->whereNull('reminder_sent_at')
            ->whereIn('status', [SeatReservation::STATUS_PENDING, SeatReservation::STATUS_SENT])
            ->where(function ($query) use ($today) {
                $query->whereHas('landingRoute', fn ($q) => $q->whereDate('day', $today))
                    ->orWhere(fn ($q) => $q->whereNull('landing_route_id')
                        ->whereNotNull('trip_guide_id')
                        ->whereDate('travel_date', $today));
            })
            ->orderBy('id')
            ->get();

        $attempts = 0;
        foreach ($pending->groupBy(fn (SeatReservation $r) => $r->groupRootId()) as $rootId => $group) {
            if ($attempts >= self::GROUPS_PER_RUN) {
                break;
            }

            $group = $group->values()->load(['landingRoute', 'seat']);

            // Asiento que no existe en la unidad: sale cuando lo reasignen.
            // Un intento fallido se reintenta hasta 15 minutos después.
            if ($group->contains(fn (SeatReservation $r) => $r->hasSeatMismatch())
                || ! Cache::add('scheduled-send:'.$rootId, true, now()->addMinutes(15))) {
                continue;
            }

            if ($attempts++ > 0) {
                Sleep::for(8)->seconds();
            }

            try {
                if ($group->first()->landing_route_id !== null) {
                    $ok = $whatsapp->deliverGroup($group, $ticketImages);
                } else {
                    // Sin viaje abierto todavía no hay QR: solo el aviso.
                    $whatsapp->sendReservationNotice($group);
                    $ok = true;
                }
            } catch (\Throwable $e) {
                Log::warning('Scheduled send failed for reservation '.$rootId.': '.$e->getMessage());
                $ok = false;
            }

            if ($ok) {
                SeatReservation::whereIn('id', $group->pluck('id'))->update(['reminder_sent_at' => now()]);
            }
        }
    }
}
