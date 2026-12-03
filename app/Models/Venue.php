<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Venue extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_INACTIVE = 'inactive';

    protected $fillable = [
        'owner_id',
        'name',
        'slug',
        'address',
        'city',
        'description',
        'facilities',
        'photo',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'facilities' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Buat slug unik otomatis bila belum diisi.
        static::creating(function (Venue $venue) {
            if (blank($venue->slug)) {
                $base = Str::slug($venue->name);
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $venue->slug = $slug;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /* ---------------------------------------------------------------
     | Relasi
     |--------------------------------------------------------------- */

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function courts(): HasMany
    {
        return $this->hasMany(Court::class);
    }

    public function operatingHours(): HasMany
    {
        return $this->hasMany(OperatingHour::class)->orderBy('day_of_week');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** Semua pemesanan pada seluruh lapangan venue ini. */
    public function bookings(): HasManyThrough
    {
        return $this->hasManyThrough(Booking::class, Court::class);
    }

    /* ---------------------------------------------------------------
     | Scope (FR-11: filter olahraga, kota, harga, nama)
     |--------------------------------------------------------------- */

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopeInCity(Builder $query, ?string $city): Builder
    {
        return $query->when($city, fn (Builder $q) => $q->where('city', $city));
    }

    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        return $query->when($keyword, function (Builder $q) use ($keyword): void {
            $q->where(function (Builder $sub) use ($keyword): void {
                $sub->where('name', 'like', "%{$keyword}%")
                    ->orWhere('address', 'like', "%{$keyword}%")
                    ->orWhere('city', 'like', "%{$keyword}%");
            });
        });
    }

    public function scopeForSport(Builder $query, int|string|null $sport): Builder
    {
        return $query->when($sport, function (Builder $q) use ($sport) {
            $q->whereHas('courts', function (Builder $c) use ($sport) {
                $c->where('is_active', true);

                // Terima id (angka) atau slug olahraga.
                is_numeric($sport)
                    ? $c->where('sport_id', $sport)
                    : $c->whereHas('sport', fn (Builder $s) => $s->where('slug', $sport));
            });
        });
    }

    public function scopePriceBetween(Builder $query, ?int $min, ?int $max): Builder
    {
        return $query->when($min || $max, function (Builder $q) use ($min, $max) {
            $q->whereHas('courts', function (Builder $c) use ($min, $max) {
                $c->where('is_active', true)
                    ->when($min, fn ($x) => $x->where('price_per_hour', '>=', $min))
                    ->when($max, fn ($x) => $x->where('price_per_hour', '<=', $max));
            });
        });
    }

    /* ---------------------------------------------------------------
     | Accessor
     |--------------------------------------------------------------- */

    public function getPhotoUrlAttribute(): string
    {
        if ($this->photo) {
            if (str_starts_with($this->photo, 'http://') || str_starts_with($this->photo, 'https://')) {
                return $this->photo;
            }
            if (str_starts_with($this->photo, 'images/')) {
                return asset($this->photo);
            }
            if (str_starts_with($this->photo, 'venues/')) {
                return route('venues.photo', $this);
            }

            return Storage::disk('public')->url($this->photo);
        }

        $fallbackByIndex = [
            'images/venues/venue_futsal_interlock_1796267733041.jpg',
            'images/venues/venue_badminton_hall_1796267732544.jpg',
            'images/venues/venue_synthetic_arena_1796267733726.jpg',
            'images/venues/venue_minisoccer_pitch_1796267733157.jpg',
            'images/venues/hero_arenabook_complex_1796267731290.jpg',
        ];

        $idx = ($this->id ? ($this->id - 1) : 0) % count($fallbackByIndex);

        return asset($fallbackByIndex[$idx]);
    }

    /** Pakai ->withAvg('reviews', 'rating') agar tidak N+1; fallback ke query. */
    public function getAverageRatingAttribute(): float
    {
        $avg = $this->attributes['reviews_avg_rating'] ?? $this->reviews()->avg('rating');

        return round((float) $avg, 1);
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }
}
