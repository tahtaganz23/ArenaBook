<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Sport extends Model
{
    protected $fillable = ['name', 'slug'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function courts(): HasMany
    {
        return $this->hasMany(Court::class);
    }

    /** Venue yang punya minimal satu lapangan untuk olahraga ini. */
    public function venues(): HasManyThrough
    {
        return $this->hasManyThrough(Venue::class, Court::class, 'sport_id', 'id', 'id', 'venue_id');
    }

    public function sparrings(): HasMany
    {
        return $this->hasMany(Sparring::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_sport_levels')
            ->withPivot(['level', 'is_favorite'])
            ->withTimestamps();
    }
}
