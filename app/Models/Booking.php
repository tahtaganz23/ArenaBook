<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class Booking extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_EXPIRED = 'expired';

    /** BR-01: status yang masih "memegang" slot. */
    public const ACTIVE_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PAID,
        self::STATUS_CONFIRMED,
    ];

    /** FR-17: batas pembatalan (jam sebelum mulai). */
    public const CANCEL_LIMIT_HOURS = 3;

    /** FR-16 / BR-03: masa berlaku pemesanan pending (menit). */
    public const PAYMENT_WINDOW_MINUTES = 60;

    protected $fillable = [
        'code',
        'user_id',
        'court_id',
        'date',
        'start_time',
        'end_time',
        'total_price',
        'status',
        'expires_at',
        'cancelled_at',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'total_price' => 'integer',
            'expires_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /* ---------------------------------------------------------------
     | Relasi
     |--------------------------------------------------------------- */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    /** Venue diambil lewat court (tidak ada kolom venue_id di bookings). */
    public function venue(): HasOneThrough
    {
        return $this->hasOneThrough(Venue::class, Court::class, 'id', 'id', 'court_id', 'venue_id');
    }

    /** Satu baris per jam; unique(court_id, date, start_time) mencegah double-booking. */
    public function slots(): HasMany
    {
        return $this->hasMany(BookingSlot::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function sparring(): HasOne
    {
        return $this->hasOne(Sparring::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    /* ---------------------------------------------------------------
     | Scope
     |--------------------------------------------------------------- */

    public function scopeStatus(Builder $query, string ...$statuses): Builder
    {
        return $query->whereIn('status', $statuses);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::ACTIVE_STATUSES);
    }

    /** Pending yang lewat batas bayar; dipakai scheduler (FR-16). */
    public function scopeShouldExpire(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now());
    }

    /** Pemesanan pada venue milik owner tertentu (BR-08). */
    public function scopeForOwner(Builder $query, int $ownerId): Builder
    {
        return $query->whereHas('court.venue', fn (Builder $q) => $q->where('owner_id', $ownerId));
    }

    public function scopeOnDate(Builder $query, Carbon|string $date): Builder
    {
        return $query->whereDate('date', $date);
    }

    /* ---------------------------------------------------------------
     | Accessor & helper
     |--------------------------------------------------------------- */

    public function getStartsAtAttribute(): Carbon
    {
        return Carbon::parse($this->date->toDateString().' '.$this->start_time);
    }

    public function getEndsAtAttribute(): Carbon
    {
        return Carbon::parse($this->date->toDateString().' '.$this->end_time);
    }

    public function getDurationHoursAttribute(): int
    {
        return (int) $this->starts_at->diffInHours($this->ends_at);
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }

    public function isConfirmed(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }

    public function isPast(): bool
    {
        return $this->ends_at->isPast();
    }

    /** FR-17: boleh dibatalkan jika masih aktif dan >= H-3 jam. */
    public function isCancellable(): bool
    {
        return $this->isActive()
            && now()->lte($this->starts_at->copy()->subHours(self::CANCEL_LIMIT_HOURS));
    }

    /** BR-04: syarat membuat sparring. */
    public function canCreateSparring(): bool
    {
        return $this->isConfirmed() && ! $this->isPast() && ! $this->sparring()->exists();
    }

    /** BR-06 / FR-31: syarat ulasan. */
    public function canBeReviewed(): bool
    {
        return $this->status === self::STATUS_COMPLETED && ! $this->review()->exists();
    }
}
