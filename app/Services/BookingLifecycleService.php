<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Sparring;
use App\Models\SparringRequest;
use App\Notifications\ArenaNotification;
use Illuminate\Support\Facades\DB;

class BookingLifecycleService
{
    public function completePastBookings(): int
    {
        $ids = Booking::query()
            ->where('status', Booking::STATUS_CONFIRMED)
            ->where(function ($query): void {
                $query->whereDate('date', '<', now()->toDateString())
                    ->orWhere(function ($today): void {
                        $today->whereDate('date', now()->toDateString())
                            ->where('end_time', '<=', now()->format('H:i:s'));
                    });
            })
            ->orderBy('id')
            ->pluck('id');

        $completed = 0;
        foreach ($ids as $id) {
            $didComplete = DB::transaction(function () use ($id): bool {
                $booking = Booking::query()->whereKey($id)->lockForUpdate()->first();
                if (! $booking || $booking->status !== Booking::STATUS_CONFIRMED || ! $booking->isPast()) {
                    return false;
                }

                $booking->update(['status' => Booking::STATUS_COMPLETED]);
                $booking->load(['user', 'sparring.creator', 'sparring.requests.user']);

                $booking->user?->notify(new ArenaNotification(
                    'Pemesanan Selesai',
                    "Jadwal {$booking->code} telah berakhir. Anda kini dapat memberikan ulasan venue.",
                    'booking',
                    route('player.workspace', ['status' => 'completed'])
                ));

                $sparring = $booking->sparring;
                if ($sparring && in_array($sparring->status, [Sparring::STATUS_OPEN, Sparring::STATUS_MATCHED], true)) {
                    $sparring->update(['status' => Sparring::STATUS_CLOSED]);

                    $participants = collect([$sparring->creator])
                        ->merge($sparring->requests
                            ->where('status', SparringRequest::STATUS_ACCEPTED)
                            ->pluck('user'))
                        ->filter()
                        ->unique('id');

                    foreach ($participants as $participant) {
                        $participant->notify(new ArenaNotification(
                            'Open Sparring Ditutup',
                            "Jadwal sparring {$sparring->team_name} telah lewat dan ditutup otomatis.",
                            'sparring',
                            route('sparrings.index')
                        ));
                    }
                }

                return true;
            });

            $completed += (int) $didComplete;
        }

        return $completed;
    }
}
