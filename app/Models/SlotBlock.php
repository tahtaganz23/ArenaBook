<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlotBlock extends Model
{
    protected $fillable = ['court_id', 'date', 'start_time', 'end_time', 'reason'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function scopeOnDate(Builder $query, Carbon|string $date): Builder
    {
        return $query->whereDate('date', $date);
    }

    /** Apakah blokir ini menutupi slot yang mulai pada $time? */
    public function covers(string $time): bool
    {
        $t = substr($time, 0, 5);

        return $t >= substr($this->start_time, 0, 5) && $t < substr($this->end_time, 0, 5);
    }
}
