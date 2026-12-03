<?php

namespace App\Console\Commands;

use App\Services\BookingLifecycleService;
use App\Services\BookingService;
use Illuminate\Console\Command;

class MaintainBookingLifecycle extends Command
{
    protected $signature = 'arenabook:maintain-bookings';

    protected $description = 'Expire unpaid bookings and complete past bookings and sparrings';

    public function handle(BookingService $bookingService, BookingLifecycleService $lifecycleService): int
    {
        $expired = $bookingService->expireStaleBookingsForCourtDate();
        $completed = $lifecycleService->completePastBookings();

        $this->info("Lifecycle updated: {$expired} expired booking(s), {$completed} completed booking(s).");

        return self::SUCCESS;
    }
}
