<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris = satu jam yang dikunci oleh sebuah pemesanan.
 * unique(court_id, date, start_time) adalah pengaman utama BR-01.
 *
 * Catatan: slot ikut dihapus (delete) saat booking cancelled/expired
 * agar jam tersebut bisa dipesan ulang.
 */
class BookingSlot extends Model
{
    protected $fillable = ['booking_id', 'court_id', 'date', 'start_time'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }
}
