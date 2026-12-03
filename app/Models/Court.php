<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Court extends Model
{
    protected $fillable = [
        'venue_id',
        'sport_id',
        'name',
        'floor_type',
        'price_per_hour',
        'peak_price',
        'peak_start_time',
        'peak_end_time',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_per_hour' => 'integer',
            'peak_price' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function sport(): BelongsTo
    {
        return $this->belongsTo(Sport::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function bookingSlots(): HasMany
    {
        return $this->hasMany(BookingSlot::class);
    }

    public function slotBlocks(): HasMany
    {
        return $this->hasMany(SlotBlock::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Tarif untuk satu slot yang dimulai pada $time (format "H:i" atau "H:i:s"). */
    public function priceAt(string $time): int
    {
        if ($this->peak_price && $this->peak_start_time && $this->peak_end_time) {
            $t = substr($time, 0, 5);
            $start = substr($this->peak_start_time, 0, 5);
            $end = substr($this->peak_end_time, 0, 5);

            if ($t >= $start && $t < $end) {
                return $this->peak_price;
            }
        }

        return $this->price_per_hour;
    }

    /** BR-07: total = jumlah jam x tarif (peak hour dihitung per jam). */
    public function calculateTotal(string $startTime, string $endTime): int
    {
        $cursor = Carbon::createFromFormat('H:i', substr($startTime, 0, 5));
        $end = Carbon::createFromFormat('H:i', substr($endTime, 0, 5));
        $total = 0;

        while ($cursor->lt($end)) {
            $total += $this->priceAt($cursor->format('H:i'));
            $cursor->addHour();
        }

        return $total;
    }
}
