<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusUnit extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'has_upper_deck',
        'canvas_width',
        'canvas_height',
        'is_active',
    ];

    protected $casts = [
        'canvas_width' => 'integer',
        'canvas_height' => 'integer',
        'is_active' => 'boolean',
        'has_upper_deck' => 'boolean',
    ];

    public function seats(): HasMany
    {
        return $this->hasMany(BusUnitSeat::class);
    }

    public function landingRoutes(): HasMany
    {
        return $this->hasMany(LandingRoute::class);
    }

    /**
     * The seat on THIS unit that stands for $oldSeat (a seat of another unit):
     * the same label; else, when both units have the same number of bookable
     * seats, the one in the same position among the labels the two don't share.
     */
    public function seatMatching(BusUnitSeat $oldSeat): ?BusUnitSeat
    {
        $sameLabel = $this->seats()->where('label', $oldSeat->label)->first();

        if ($sameLabel) {
            return $sameLabel;
        }

        $old = BusUnitSeat::bookable()->where('bus_unit_id', $oldSeat->bus_unit_id)->get();
        $new = $this->seats()->bookable()->get();

        if ($old->count() !== $new->count()) {
            return null;
        }

        $oldOnly = $old->whereNotIn('label', $new->pluck('label'))->sortBy('label', SORT_NATURAL)->values();
        $newOnly = $new->whereNotIn('label', $old->pluck('label'))->sortBy('label', SORT_NATURAL)->values();
        $position = $oldOnly->search(fn (BusUnitSeat $s) => $s->id === $oldSeat->id);

        return $position === false ? null : $newOnly->get($position);
    }

    public function bookableSeatsCount(): int
    {
        return $this->seats()->bookable()->count();
    }
}
