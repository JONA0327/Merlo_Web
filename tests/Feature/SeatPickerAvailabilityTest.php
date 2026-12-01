<?php

use App\Models\SeatReservation;

/**
 * SeatReservation::pickerAvailability() is the single place that decides
 * which seats block a NEW ida/redondo/especial sale vs. a NEW regreso sale
 * for a given date — shared by AdminTripGuideController::show() (a guide
 * staged ahead of a real trip) and its own showOpenTrip() (the real trip).
 * Before it existed, each of those two places computed this on its own and
 * drifted apart twice: first an outbound sale got blocked by an unrelated
 * return-leg booking, then a regreso sale got blocked by an unrelated
 * ida-only outbound. Pinning the rules directly against this one function
 * means a future change only has to get it right once, and any regression
 * shows up here regardless of which controller path triggered it.
 */
function row(array $attrs): SeatReservation
{
    return SeatReservation::make(array_merge([
        'status' => SeatReservation::STATUS_PENDING,
        'leg' => SeatReservation::LEG_OUTBOUND,
        'trip_type' => 'one_way',
    ], $attrs));
}

test('an outbound booking never blocks a regreso, and a regreso never blocks an outbound', function () {
    $availability = SeatReservation::pickerAvailability(collect([
        row(['bus_unit_seat_id' => 1, 'leg' => 'outbound', 'trip_type' => 'especial', 'status' => 'pending']),
        row(['bus_unit_seat_id' => 2, 'leg' => 'return', 'trip_type' => 'regreso', 'status' => 'sent']),
    ]));

    // Seat 1's outbound status blocks a NEW outbound sale, but never shows
    // up as a return-leg seat (so it can't block a regreso).
    expect($availability['seatStatuses']->get(1))->toBe('pending')
        ->and($availability['returnLegSeatIds']->contains(1))->toBeFalse();

    // Seat 2's return booking blocks a NEW regreso, but never shows up as
    // an outbound status (so it can't block ida/redondo/especial).
    expect($availability['returnLegSeatIds']->contains(2))->toBeTrue()
        ->and($availability['seatStatuses']->has(2))->toBeFalse();
});

test('a plain ida with no return of its own is "ida only" and open for someone else\'s same-day regreso', function () {
    $availability = SeatReservation::pickerAvailability(collect([
        row(['bus_unit_seat_id' => 10, 'leg' => 'outbound', 'trip_type' => 'one_way']),
    ]));

    expect($availability['idaOnlySeatIds']->all())->toBe([10]);
});

test('a round_trip/especial outbound is NOT "ida only" — it keeps the seat for its own return', function () {
    $availability = SeatReservation::pickerAvailability(collect([
        row(['bus_unit_seat_id' => 11, 'leg' => 'outbound', 'trip_type' => 'round_trip']),
        row(['bus_unit_seat_id' => 12, 'leg' => 'outbound', 'trip_type' => 'especial']),
    ]));

    expect($availability['idaOnlySeatIds']->all())->toBe([]);
});

test('an ida that already has its own return staged is NOT "ida only" anymore', function () {
    $availability = SeatReservation::pickerAvailability(collect([
        row(['bus_unit_seat_id' => 20, 'leg' => 'outbound', 'trip_type' => 'one_way']),
        row(['bus_unit_seat_id' => 20, 'leg' => 'return', 'trip_type' => 'one_way']),
    ]));

    expect($availability['idaOnlySeatIds']->all())->toBe([])
        ->and($availability['returnLegSeatIds']->contains(20))->toBeTrue();
});

test('seatTripTypes reports the most recent outbound booking per seat', function () {
    $availability = SeatReservation::pickerAvailability(collect([
        row(['bus_unit_seat_id' => 30, 'leg' => 'outbound', 'trip_type' => 'one_way']),
        row(['bus_unit_seat_id' => 30, 'leg' => 'outbound', 'trip_type' => 'regreso']),
    ]));

    expect($availability['seatTripTypes']->get(30))->toBe('regreso');
});

test('a redondo/especial whose return moved to another day frees its seat for a regreso', function () {
    $availability = SeatReservation::pickerAvailability(collect([
        row(['bus_unit_seat_id' => 40, 'trip_type' => 'round_trip', 'return_changed_to_reservation_id' => 900]),
        row(['bus_unit_seat_id' => 41, 'trip_type' => 'especial', 'return_changed_to_reservation_id' => 901]),
        row(['bus_unit_seat_id' => 42, 'trip_type' => 'round_trip']),
    ]));

    expect($availability['idaOnlySeatIds']->all())->toBe([40, 41]);
});

test('once someone takes that regreso the seat is no longer free', function () {
    $availability = SeatReservation::pickerAvailability(collect([
        row(['bus_unit_seat_id' => 50, 'trip_type' => 'round_trip', 'return_changed_to_reservation_id' => 902]),
        row(['bus_unit_seat_id' => 50, 'trip_type' => 'regreso', 'leg' => 'return']),
    ]));

    expect($availability['idaOnlySeatIds']->all())->toBe([])
        ->and($availability['returnLegSeatIds']->contains(50))->toBeTrue();
});
