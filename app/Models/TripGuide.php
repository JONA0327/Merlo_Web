<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * A "guía" is a staging area for seat reservations made for a route/date
 * range BEFORE the real trip (LandingRoute) exists in the system — some
 * trips aren't "opened" (created here) until the same day or a few days
 * before departure, but customers still call ahead to reserve specific
 * seats. A guide holds those as SeatReservation rows with no
 * landing_route_id yet (just a bus_unit_seat_id + travel_date); once a
 * matching trip is created, linkTrip() attaches them automatically.
 */
class TripGuide extends Model
{
    use HasFactory;

    // Made by hand from "Nueva guía" vs. created automatically for a trip. They
    // never share a row (see the migration that added `source`).
    public const SOURCE_MANUAL = 'manual';
    public const SOURCE_TRIP = 'trip';

    protected $fillable = [
        'from',
        'to',
        'bus_unit_id',
        'date_from',
        'date_to',
        'notes',
        'source',
        'recurring_weekdays',
        'rolling',
    ];

    protected $casts = [
        'date_from' => 'date',
        'date_to' => 'date',
        'recurring_weekdays' => 'array',
        'rolling' => 'boolean',
    ];

    public function isManual(): bool
    {
        return $this->source === self::SOURCE_MANUAL;
    }

    /** Guides created automatically for a trip (everything that is not manual). */
    public function scopeAuto(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('source')->orWhere('source', '!=', self::SOURCE_MANUAL));
    }

    /** A manual guide that repeats on certain weekdays instead of covering every day of its range. */
    public function isRecurring(): bool
    {
        return ! empty($this->recurring_weekdays);
    }

    /** True when the guide is active on $date: inside its range and, if recurring, on one of its weekdays. */
    public function runsOn(\DateTimeInterface $date): bool
    {
        return $this->coversDate($date)
            && (! $this->isRecurring() || in_array((int) $date->format('w'), array_map('intval', $this->recurring_weekdays), true));
    }

    /** "Lun, Mié" for a recurring guide, null otherwise. */
    public function weekdaysLabel(): ?string
    {
        if (! $this->isRecurring()) {
            return null;
        }

        $names = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];

        return collect($this->recurring_weekdays)->map(fn ($d) => (int) $d)->sort()->map(fn ($d) => $names[$d] ?? '?')->implode(', ');
    }

    /** First date on/after $from on which the guide runs (falls back to date_from). */
    public function nextRunningDate(?\Carbon\Carbon $from = null): \Carbon\Carbon
    {
        $day = ($from ?? now())->copy()->startOfDay();
        if ($day->lt($this->date_from)) {
            $day = $this->date_from->copy();
        }
        for ($i = 0; $i < 366 && $day->lte($this->date_to); $i++, $day->addDay()) {
            if ($this->runsOn($day)) {
                return $day->copy();
            }
        }

        return $this->date_from->copy();
    }

    /** A rolling manual guide keeps its end ~$weeks weeks ahead, like a recurring trip's guide does. */
    public function extendRollingWindow(int $weeks = 4): void
    {
        if (! $this->rolling) {
            return;
        }

        $horizon = now()->startOfDay()->addWeeks($weeks);
        if ($horizon->gt($this->date_to)) {
            $this->update(['date_to' => $horizon->toDateString()]);
        }
    }

    public function busUnit(): BelongsTo
    {
        return $this->belongsTo(BusUnit::class);
    }

    /** @var array<string, int>|null per-date bus overrides, 'Y-m-d' => bus_unit_id */
    private ?array $dateUnits = null;

    /**
     * Per-date bus overrides (trip_guide_date_units): one guide spans many
     * days but a given day can run a different "plantilla".
     *
     * @return array<string, int>
     */
    public function dateUnits(): array
    {
        return $this->dateUnits ??= DB::table('trip_guide_date_units')
            ->where('trip_guide_id', $this->id)
            ->pluck('bus_unit_id', 'date')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /** The bus unit this guide uses on $date: the override, else the guide's own. */
    public function busUnitIdFor(\DateTimeInterface $date): int
    {
        return $this->dateUnits()[$date->format('Y-m-d')] ?? $this->bus_unit_id;
    }

    public function busUnitFor(\DateTimeInterface $date): BusUnit
    {
        return BusUnit::with('seats')->findOrFail($this->busUnitIdFor($date));
    }

    public function seatReservations(): HasMany
    {
        return $this->hasMany(SeatReservation::class);
    }

    /**
     * Reservations still waiting for a real trip to attach to —
     * everything shown/editable from the guide's own page.
     */
    public function pendingSeatReservations(): HasMany
    {
        return $this->seatReservations()->whereNull('landing_route_id');
    }

    /**
     * The guide a reservation for this route on $date should be staged
     * in: one already covering the date; else the nearest one for this
     * route, stretched to reach it; only creating a brand-new one when
     * the route has none at all — keeps every staged apartado for a
     * route under ONE guide instead of spawning one per date. Not
     * filtered by bus_unit_id: the "plantilla" may have changed (see
     * AdminTripGuideController::update()), and the guide actually there
     * for this date is still the right place. Only a brand-new guide
     * defaults to $busUnitId. Call inside a transaction (rows locked).
     */
    public static function forRouteOnDate(string $from, string $to, ?int $busUnitId, \Carbon\Carbon $date, string $notes): self
    {
        $routeGuides = static::query()
            ->where('from', $from)
            ->where('to', $to)
            ->lockForUpdate()
            ->get();

        // whereDate()-equivalent in PHP (comparing Carbon values, not
        // raw SQL strings): a raw where('date_from', '<=', ...) once
        // silently never matched because the column stores a full
        // "Y-m-d 00:00:00" datetime that sorts after a bare "Y-m-d".
        $guide = $routeGuides->first(fn (self $g) => $g->coversDate($date));

        if (! $guide) {
            $guide = $routeGuides->sortBy(fn (self $g) => min(
                abs($g->date_from->diffInDays($date)),
                abs($g->date_to->diffInDays($date))
            ))->first();

            if ($guide) {
                $guide->update([
                    'date_from' => $date->lt($guide->date_from) ? $date->toDateString() : $guide->date_from,
                    'date_to' => $date->gt($guide->date_to) ? $date->toDateString() : $guide->date_to,
                ]);
            }
        }

        return $guide ?? static::create([
            'from' => $from,
            'to' => $to,
            'bus_unit_id' => $busUnitId,
            'date_from' => $date->toDateString(),
            'date_to' => $date->toDateString(),
            'notes' => $notes,
            'source' => self::SOURCE_TRIP,
        ]);
    }

    /** The active recurring trip this guide was provisioned for (holds its boarding legends). */
    public function recurringTrip(): ?LandingRoute
    {
        // By destination only, never by bus unit: any active recurring trip to
        // the same place that already has its boarding message provides it
        // (same origin preferred).
        return LandingRoute::where('is_active', true)
            ->whereNotNull('recurring_weekdays')
            ->where('to', $this->to)
            ->whereNotNull('boarding_outbound_legend')
            ->where('boarding_outbound_legend', '!=', '')
            ->orderByRaw('`from` = ? desc', [$this->from])
            ->orderBy('id')
            ->first();
    }

    public function coversDate(\DateTimeInterface $date): bool
    {
        return $this->date_from->lte($date) && $this->date_to->gte($date);
    }

    /**
     * Whether a trip qualifies as "the trip this guide was staged for" —
     * same route, same physical bus (so bus_unit_seat_id references line
     * up without remapping), and its day falls inside the guide's window.
     */
    public function matchesTrip(LandingRoute $trip): bool
    {
        return $this->from === $trip->from
            && $this->to === $trip->to
            && $this->bus_unit_id === $trip->bus_unit_id
            && $trip->day !== null
            && $this->coversDate($trip->day);
    }

    /**
     * Called whenever a trip is created/edited (see
     * AdminLandingRouteController) — finds every guide whose route, bus
     * unit and date range match this trip, and attaches every
     * still-pending reservation staged for that exact day. Recomputes
     * unit_price/leg from the now-real trip, same as a normal apartado.
     *
     * Also checks the REVERSE direction: a return leg staged via
     * SeatReservation::createReturnLegTicket() lives on the SAME guide as
     * its outbound ticket (not a separate reversed guide — the user's
     * call, since it's conceptually "the same trip, just the way back"),
     * marked by having a source_reservation_id. Those are only ever
     * destined for a trip going the opposite way, so they're matched
     * here against THIS trip when this trip is that reverse direction —
     * never against a same-direction trip, even though they sit in a
     * same-direction guide.
     *
     * The guide's bus unit no longer has to match the trip's exactly —
     * an admin can open the real trip on a different "plantilla" than the
     * guide assumed. Matching reservations get remapped by seat LABEL
     * onto the trip's actual bus (see remapReservationForTrip()); any
     * that can't be (label doesn't exist on the new bus, or it's already
     * taken there) still get linked — so they show up in Apartar asientos
     * for the admin to fix — but are flagged by
     * SeatReservation::hasSeatMismatch() and never get the automatic
     * WhatsApp send, and are returned as 'unmatched' so the caller can
     * warn right away.
     *
     * @return array{linked: int, unmatched: array<int, string>}
     */
    public static function linkTrip(LandingRoute $trip): array
    {
        if ($trip->day === null || $trip->bus_unit_id === null) {
            return ['linked' => 0, 'unmatched' => []];
        }

        $linked = 0;
        $rootIds = [];
        $mismatchedRootIds = [];
        $unmatchedLabels = [];

        $forwardGuides = static::query()
            ->where('from', $trip->from)
            ->where('to', $trip->to)
            ->where('date_from', '<=', $trip->day)
            ->where('date_to', '>=', $trip->day)
            ->get();

        // Return legs staged in a same-direction guide belong to this
        // same trip's manifest (ida y regreso viajan juntos) unless a
        // real reverse-direction trip exists that day to take them.
        $reverseTripExists = LandingRoute::query()
            ->where('from', $trip->to)
            ->where('to', $trip->from)
            ->whereDate('day', $trip->day)
            ->exists();

        // Units running this route that day, to leave each unit's apartados to it.
        $unitsThatDay = LandingRoute::query()
            ->where('from', $trip->from)
            ->where('to', $trip->to)
            ->whereDate('day', $trip->day)
            ->pluck('bus_unit_id');

        foreach ($forwardGuides as $guide) {
            $guideUnit = $guide->busUnitIdFor($trip->day);
            // This trip takes the guide's own apartados when it runs the guide's
            // unit, or when an automatic guide has no trip of its unit that day.
            $takesOwn = $guideUnit === $trip->bus_unit_id
                || (! $guide->isManual() && ! $unitsThatDay->contains($guideUnit));

            $reservations = $guide->pendingSeatReservations()
                ->when(! $takesOwn, fn ($q) => $q->whereNotNull('source_reservation_id'))
                ->when($reverseTripExists, fn ($q) => $q->whereNull('source_reservation_id'))
                ->whereDate('travel_date', $trip->day)
                ->with('seat')
                ->get();

            foreach ($reservations as $reservation) {
                $matched = static::remapReservationForTrip($reservation, $trip);
                if (static::seatTakenOnTrip($reservation, $trip)) {
                    $unmatchedLabels[] = ($reservation->seat?->label ?? "#{$reservation->bus_unit_seat_id}").' (ya ocupado)';
                    continue;
                }
                $reservation->landing_route_id = $trip->id;
                if ($matched) {
                    if ($reservation->source_reservation_id === null) {
                        $reservation->unit_price = $trip->seatPriceFor(
                            $reservation->trip_type,
                            TripTicketPrice::SEATS_PER_MANCUERNA,
                            $reservation->passenger_type ?: SeatReservation::PASSENGER_ADULT
                        );
                    }
                } else {
                    $unmatchedLabels[] = $reservation->seat?->label ?? "#{$reservation->bus_unit_seat_id}";
                }
                $reservation->save();

                $rootId = static::rootIdFor($reservation);
                $rootIds[] = $rootId;
                if (! $matched) {
                    $mismatchedRootIds[] = $rootId;
                }
                $linked++;
            }
        }

        $reverseGuides = static::query()
            ->where('from', $trip->to)
            ->where('to', $trip->from)
            ->where('date_from', '<=', $trip->day)
            ->where('date_to', '>=', $trip->day)
            ->get();

        foreach ($reverseGuides as $guide) {
            $reservations = $guide->pendingSeatReservations()
                ->whereNotNull('source_reservation_id')
                ->whereDate('travel_date', $trip->day)
                ->with('seat')
                ->get();

            foreach ($reservations as $reservation) {
                // Price was already fixed when the return was agendado
                // (free for a round-trip/especial reschedule, or charged
                // the "De regreso" price for an ida) — don't recompute it
                // off the now-real trip's own pricing, just the seat.
                $matched = static::remapReservationForTrip($reservation, $trip);
                if (static::seatTakenOnTrip($reservation, $trip)) {
                    $unmatchedLabels[] = ($reservation->seat?->label ?? "#{$reservation->bus_unit_seat_id}").' (ya ocupado)';
                    continue;
                }
                $reservation->landing_route_id = $trip->id;
                if (! $matched) {
                    $unmatchedLabels[] = $reservation->seat?->label ?? "#{$reservation->bus_unit_seat_id}";
                }
                $reservation->save();

                $rootId = static::rootIdFor($reservation);
                $rootIds[] = $rootId;
                if (! $matched) {
                    $mismatchedRootIds[] = $rootId;
                }
                $linked++;
            }
        }

        // One queued notification per GROUP (not per seat) — a 4-seat
        // apartado staged in the guide should send one combined ticket,
        // not four separate WhatsApp messages. Queued rather than sent
        // here so opening a trip that resolves several groups at once
        // doesn't fire them all synchronously or back to back. A group
        // with ANY unmatched seat is skipped entirely — reassigning that
        // seat from Apartar asientos re-dispatches it (see
        // AdminSeatReservationController::reassignSeat()).
        foreach (array_unique($rootIds) as $rootId) {
            if (in_array($rootId, $mismatchedRootIds, true)) {
                continue;
            }
            // Sin envío automático al abrir el viaje: el cliente ya recibió su aviso al reservar.
        }

        return ['linked' => $linked, 'unmatched' => array_values(array_unique($unmatchedLabels))];
    }

    /**
     * A trip switched units: the manual guides that were showing it move to the new
     * unit for that day, so they keep finding it (and their pending apartados follow).
     */
    public static function followUnitChange(LandingRoute $trip, int $oldBusUnitId): void
    {
        if ($trip->day === null || $trip->bus_unit_id === null || $trip->bus_unit_id === $oldBusUnitId) {
            return;
        }

        static::where('source', self::SOURCE_MANUAL)
            ->where('from', $trip->from)
            ->where('to', $trip->to)
            ->get()
            ->filter(fn (self $g) => $g->runsOn($trip->day) && $g->busUnitIdFor($trip->day) === $oldBusUnitId)
            ->each(function (self $guide) use ($trip) {
                DB::transaction(function () use ($guide, $trip) {
                    $guide->remapSeatsTo($trip->busUnit()->first(), $trip->day);
                    DB::table('trip_guide_date_units')->updateOrInsert(
                        ['trip_guide_id' => $guide->id, 'date' => $trip->day->toDateString()],
                        ['bus_unit_id' => $trip->bus_unit_id, 'updated_at' => now(), 'created_at' => now()]
                    );
                });
                $guide->dateUnits = null;
            });
    }

    /** Another reservation already holds this seat+leg on the trip (unique index). */
    private static function seatTakenOnTrip(SeatReservation $reservation, LandingRoute $trip): bool
    {
        return SeatReservation::where('landing_route_id', $trip->id)
            ->where('bus_unit_seat_id', $reservation->bus_unit_seat_id)
            ->where('leg', $reservation->leg)
            ->where('id', '!=', $reservation->id)
            ->exists();
    }

    /**
     * Makes sure $reservation's bus_unit_seat_id actually belongs to the
     * trip's bus unit — trivially true when the guide was staged on the
     * same bus already, otherwise looks up the same-labeled seat on the
     * trip's bus and re-points to it. Skips the remap (leaves the stale
     * seat id, flagged by hasSeatMismatch()) when no same-labeled seat
     * exists on the new bus, or another reservation on this trip already
     * holds it for the same leg.
     */
    public static function remapReservationForTrip(SeatReservation $reservation, LandingRoute $trip): bool
    {
        if ($reservation->seat && $reservation->seat->bus_unit_id === $trip->bus_unit_id) {
            return true;
        }

        $newSeat = $reservation->seat ? $trip->busUnit->seatMatching($reservation->seat) : null;

        if (! $newSeat) {
            return false;
        }

        $taken = SeatReservation::where('landing_route_id', $trip->id)
            ->where('bus_unit_seat_id', $newSeat->id)
            ->where('leg', $reservation->leg)
            ->exists();

        if ($taken) {
            return false;
        }

        $reservation->bus_unit_seat_id = $newSeat->id;

        return true;
    }

    /**
     * Plantilla switched on a trip that already has reservations: re-point
     * each one to the same-labeled seat on the new bus (guide-staged
     * apartados first, then oldest first, so on a clash the earlier booking
     * keeps the seat). Seats whose
     * label doesn't exist, or that an earlier booking already took, stay
     * flagged by hasSeatMismatch() for manual reassignment.
     *
     * @return array<int, string> labels that couldn't be remapped
     */
    public static function remapTripReservations(LandingRoute $trip): array
    {
        $unmatched = [];

        // Guide-staged apartados (trip_guide_id kept after linking) were
        // booked first, so they win a clash over ones added on the trip.
        $trip->seatReservations()->with('seat')->orderByRaw('trip_guide_id is null')->orderBy('created_at')->orderBy('id')->get()
            ->each(function (SeatReservation $r) use ($trip, &$unmatched) {
                if (! static::remapReservationForTrip($r, $trip)) {
                    $unmatched[] = $r->seat?->label ?? "#{$r->bus_unit_seat_id}";
                } elseif ($r->isDirty('bus_unit_seat_id')) {
                    $r->save();
                }
            });

        return array_values(array_unique($unmatched));
    }

    private static function rootIdFor(SeatReservation $reservation): int
    {
        return $reservation->groupRootId();
    }

    /**
     * Re-points every still-pending reservation's bus_unit_seat_id to the
     * seat with the same label on the new bus unit (called right before
     * bus_unit_id is actually changed on the guide). Seats whose label
     * doesn't exist on the new unit are left pointing at the old seat and
     * returned so the caller can warn the admin — those need a manual fix
     * before the guide can safely link to a real trip.
     *
     * @return Collection<int, string> labels that couldn't be remapped
     */
    public function remapSeatsTo(BusUnit $newBusUnit, ?\Carbon\Carbon $onlyDate = null): Collection
    {
        // Whole-guide switch skips dates that run their own bus (per-date
        // override); a per-date switch touches just that date.
        $overrides = $this->dateUnits();
        $reservations = $this->pendingSeatReservations()->with('seat')->get()
            ->filter(fn (SeatReservation $r) => $onlyDate
                ? $r->travel_date->isSameDay($onlyDate)
                : ! isset($overrides[$r->travel_date->toDateString()]));

        $unmatched = collect();

        foreach ($reservations as $reservation) {
            $oldLabel = $reservation->seat?->label;
            $newSeat = $reservation->seat ? $newBusUnit->seatMatching($reservation->seat) : null;

            if ($newSeat) {
                $reservation->update(['bus_unit_seat_id' => $newSeat->id]);
            } else {
                $unmatched->push($oldLabel ?? "#{$reservation->bus_unit_seat_id}");
            }
        }

        return $unmatched->unique()->values();
    }

    /**
     * Finds (or creates) the one guide for a recurring trip's exact
     * route+bus, and makes sure it reaches at least $weeksAhead from
     * today — extending date_to forward, never shrinking it, so the
     * guide's window keeps "rolling" indefinitely every time this runs
     * (called from AdminLandingRouteController on save, from this
     * controller's index(), and from the daily guides:provision-recurring
     * command — see routes/console.php). Exact match on bus_unit_id
     * (unlike linkTrip()'s relaxed from/to-only matching for the "the
     * plantilla changed after booking" case): a recurring trip already
     * declares its own bus, so there's no ambiguity to resolve here.
     */
    /**
     * Every trip — recurring or a one-off specific date — gets exactly
     * one guide from the moment it's created, so Apartar asientos/Guías
     * is a single unified screen with no "this route never had a guide"
     * edge case: a recurring trip rolls ensureForRecurringTrip()'s 4-week
     * window as always; a dated trip gets (or stretches) the guide that
     * already covers its own day, via forRouteOnDate() — the exact same
     * find-or-stretch-or-create mechanism manual staging already used.
     * For a dated trip, the guide's job is mostly organizational (the
     * trip is real from day one, there's no staging phase) — it just
     * means every route always has a guide to land on.
     */
    public static function ensureForTrip(LandingRoute $trip): ?self
    {
        if ($trip->bus_unit_id === null) {
            return null;
        }

        if ($trip->isRecurring()) {
            return static::ensureForRecurringTrip($trip);
        }

        if ($trip->day === null) {
            return null;
        }

        return static::forTripOnDate($trip->from, $trip->to, $trip->bus_unit_id, $trip->day, 'Creada automáticamente para el viaje del '.$trip->day->format('d/m/Y').'.');
    }

    public static function ensureForRecurringTrip(LandingRoute $trip, int $weeksAhead = 4): ?self
    {
        if (! $trip->isRecurring() || $trip->bus_unit_id === null) {
            return null;
        }

        $today = now()->startOfDay();
        $horizon = $today->copy()->addWeeks($weeksAhead);

        $guide = static::auto()
            ->where('from', $trip->from)
            ->where('to', $trip->to)
            ->where('bus_unit_id', $trip->bus_unit_id)
            ->first();

        if ($guide) {
            if ($horizon->gt($guide->date_to)) {
                $guide->update(['date_to' => $horizon->toDateString()]);
            }

            return $guide;
        }

        return static::create([
            'from' => $trip->from,
            'to' => $trip->to,
            'bus_unit_id' => $trip->bus_unit_id,
            'date_from' => $today->toDateString(),
            'date_to' => $horizon->toDateString(),
            'notes' => 'Creada automáticamente para el viaje recurrente ('.$trip->recurringWeekdaysLabel().').',
            'source' => self::SOURCE_TRIP,
        ]);
    }

    /**
     * The automatic guide of a one-off dated trip: same route AND same bus (so two
     * trips to the same place with different units each keep their own guide, and
     * their own tab/color in the weekly strip), reusing the one already covering the
     * day, else stretching the nearest, else creating it. It never touches a manual
     * guide, however similar. Call inside a transaction.
     */
    public static function forTripOnDate(string $from, string $to, int $busUnitId, \Carbon\Carbon $date, string $notes): self
    {
        $guides = static::auto()
            ->where('from', $from)
            ->where('to', $to)
            ->where('bus_unit_id', $busUnitId)
            ->lockForUpdate()
            ->get();

        $guide = $guides->first(fn (self $g) => $g->coversDate($date));

        if (! $guide) {
            $guide = $guides->sortBy(fn (self $g) => min(
                abs($g->date_from->diffInDays($date)),
                abs($g->date_to->diffInDays($date))
            ))->first();

            if ($guide) {
                $guide->update([
                    'date_from' => $date->lt($guide->date_from) ? $date->toDateString() : $guide->date_from,
                    'date_to' => $date->gt($guide->date_to) ? $date->toDateString() : $guide->date_to,
                ]);
            }
        }

        return $guide ?? static::create([
            'from' => $from,
            'to' => $to,
            'bus_unit_id' => $busUnitId,
            'date_from' => $date->toDateString(),
            'date_to' => $date->toDateString(),
            'notes' => $notes,
            'source' => self::SOURCE_TRIP,
        ]);
    }
}
