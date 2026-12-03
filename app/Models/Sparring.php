<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Sparring extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_MATCHED = 'matched';
    public const STATUS_CLOSED = 'closed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'booking_id',
        'creator_id',
        'team_name',
        'sport_id',
        'level',
        'players_needed',
        'cost_share',
        'note',
        'status',
        'match_score',
        'sportsmanship_rating',
    ];

    protected function casts(): array
    {
        return [
            'players_needed' => 'integer',
            'cost_share' => 'integer',
            'sportsmanship_rating' => 'integer',
        ];
    }

    /* ---------------------------------------------------------------
     | Relasi
     |--------------------------------------------------------------- */

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function sport(): BelongsTo
    {
        return $this->belongsTo(Sport::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(SparringRequest::class);
    }

    /** Lawan yang sudah diterima (FR-25). */
    public function acceptedRequest(): HasOne
    {
        return $this->hasOne(SparringRequest::class)
            ->where('status', SparringRequest::STATUS_ACCEPTED);
    }

    /* ---------------------------------------------------------------
     | Scope (FR-23: filter olahraga, tanggal, level, kota)
     |--------------------------------------------------------------- */

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_OPEN);
    }

    public function scopeForSport(Builder $query, ?int $sportId): Builder
    {
        return $query->when($sportId, fn (Builder $q) => $q->where('sport_id', $sportId));
    }

    public function scopeLevel(Builder $query, ?string $level): Builder
    {
        return $query->when($level, fn (Builder $q) => $q->where('level', $level));
    }

    public function scopeOnDate(Builder $query, ?string $date): Builder
    {
        return $query->when($date, fn (Builder $q) => $q->whereHas(
            'booking',
            fn (Builder $b) => $b->whereDate('date', $date)
        ));
    }

    public function scopeInCity(Builder $query, ?string $city): Builder
    {
        return $query->when($city, fn (Builder $q) => $q->whereHas(
            'booking.court.venue',
            fn (Builder $v) => $v->where('city', $city)
        ));
    }

    /** Belum lewat jadwal; dipakai daftar sparring terbuka. */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->whereHas('booking', function (Builder $b) {
            $b->whereDate('date', '>', now()->toDateString())
                ->orWhere(function (Builder $x) {
                    $x->whereDate('date', now()->toDateString())
                        ->where('start_time', '>', now()->format('H:i:s'));
                });
        });
    }

    /* ---------------------------------------------------------------
     | Helper
     |--------------------------------------------------------------- */

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function isCreator(User $user): bool
    {
        return $this->creator_id === $user->id;
    }

    /** BR-05: tidak boleh mengajukan ke sparring sendiri / dua kali. */
    public function canBeRequestedBy(User $user): bool
    {
        return $this->isOpen()
            && ! $this->isCreator($user)
            && ! $this->requests()->where('user_id', $user->id)->exists();
    }
}
