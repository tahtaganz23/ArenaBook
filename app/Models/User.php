<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_OWNER = 'owner';
    public const ROLE_PLAYER = 'player';

    /**
     * `role` dan `is_active` sengaja TIDAK mass-assignable agar pengguna
     * tidak bisa menaikkan hak aksesnya sendiri lewat request. Set secara
     * eksplisit di controller/service (mis. lewat forceFill) setelah role
     * divalidasi hanya boleh 'player' atau 'owner' saat registrasi.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /* ---------------------------------------------------------------
     | Relasi
     |--------------------------------------------------------------- */

    /** Venue yang dimiliki (role: owner). */
    public function venues(): HasMany
    {
        return $this->hasMany(Venue::class, 'owner_id');
    }

    /** Pemesanan yang dibuat pemain. */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** Postingan sparring yang dibuat pengguna. */
    public function sparrings(): HasMany
    {
        return $this->hasMany(Sparring::class, 'creator_id');
    }

    /** Permintaan bergabung sparring yang diajukan pengguna. */
    public function sparringRequests(): HasMany
    {
        return $this->hasMany(SparringRequest::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** Pembayaran yang diverifikasi pengguna ini (pemilik/admin). */
    public function verifiedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'verified_by');
    }

    /** Level permainan per olahraga (FR-04). */
    public function sportLevels(): HasMany
    {
        return $this->hasMany(UserSportLevel::class);
    }

    /** Olahraga yang diikuti, dengan level & status favorit di pivot. */
    public function sports(): BelongsToMany
    {
        return $this->belongsToMany(Sport::class, 'user_sport_levels')
            ->withPivot(['level', 'is_favorite'])
            ->withTimestamps();
    }

    /* ---------------------------------------------------------------
     | Scope
     |--------------------------------------------------------------- */

    public function scopeRole(Builder $query, string $role): Builder
    {
        return $query->where('role', $role);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /* ---------------------------------------------------------------
     | Helper & accessor
     |--------------------------------------------------------------- */

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isOwner(): bool
    {
        return $this->role === self::ROLE_OWNER;
    }

    public function isPlayer(): bool
    {
        return $this->role === self::ROLE_PLAYER;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function getAvatarUrlAttribute(): string
    {
        return $this->avatar
            ? Storage::disk('public')->url($this->avatar)
            : 'https://ui-avatars.com/api/?background=0D8ABC&color=fff&name='.urlencode($this->name);
    }
}
