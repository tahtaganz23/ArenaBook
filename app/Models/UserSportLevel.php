<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSportLevel extends Model
{
    public const LEVEL_BEGINNER = 'pemula';
    public const LEVEL_INTERMEDIATE = 'menengah';
    public const LEVEL_ADVANCED = 'mahir';

    public const LEVELS = [
        self::LEVEL_BEGINNER,
        self::LEVEL_INTERMEDIATE,
        self::LEVEL_ADVANCED,
    ];

    protected $fillable = ['user_id', 'sport_id', 'level', 'is_favorite'];

    protected function casts(): array
    {
        return [
            'is_favorite' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sport(): BelongsTo
    {
        return $this->belongsTo(Sport::class);
    }
}
