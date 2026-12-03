<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\Payment;
use App\Models\SlotBlock;
use App\Models\Sport;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $owner = $request->user();
        $tab = $request->string('tab')->toString();
        $tab = in_array($tab, ['overview', 'payments', 'venues', 'schedule'], true) ? $tab : 'overview';
        $period = $request->string('period')->toString();
        $period = in_array($period, ['today', 'week', 'month'], true) ? $period : 'month';

        $venues = $owner->venues()
            ->with(['courts.sport', 'operatingHours'])
            ->withCount('bookings')
            ->orderBy('id')
            ->get();

        $courtIds = $venues->flatMap(fn (Venue $venue) => $venue->courts->pluck('id'))->all();
        $payments = Booking::query()
            ->whereIn('court_id', $courtIds ?: [-1])
            ->where('status', Booking::STATUS_PAID)
            ->with(['user:id,name,phone', 'court.venue', 'payment'])
            ->latest('date')
            ->get();
        $paymentProofAvailable = $payments->mapWithKeys(function (Booking $booking): array {
            $path = $booking->payment?->proof_path;

            return [$booking->id => $path !== null && Storage::disk('private')->exists($path)];
        });

        $days = match ($period) {
            'today' => 1,
            'week' => 7,
            default => 30,
        };
        $periodStart = now()->startOfDay()->subDays($days - 1);
        $periodEnd = now()->endOfDay();
        $bookings = Booking::query()
            ->whereIn('court_id', $courtIds ?: [-1])
            ->whereBetween('date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->with(['user:id,name', 'court.venue', 'court.sport'])
            ->latest('date')
            ->get();

        $revenueBookings = $bookings->whereIn('status', [Booking::STATUS_CONFIRMED, Booking::STATUS_COMPLETED]);
        $revenue = $revenueBookings->sum('total_price');
        $bookedHours = $revenueBookings->sum(fn (Booking $booking): int => $booking->duration_hours);

        $activeCourtCount = $venues->sum(fn (Venue $venue): int => $venue->courts->where('is_active', true)->count());
        $capacityHours = 0;
        for ($date = $periodStart->copy(); $date->lte($periodEnd); $date->addDay()) {
            foreach ($venues as $venue) {
                $operatingHour = $venue->operatingHours->firstWhere('day_of_week', $date->dayOfWeek);
                $open = $operatingHour ? (int) substr($operatingHour->open_time, 0, 2) : 7;
                $close = $operatingHour ? (int) substr($operatingHour->close_time, 0, 2) : 23;
                if ($operatingHour?->is_closed) {
                    continue;
                }

                $capacityHours += max(0, $close - $open) * $venue->courts->where('is_active', true)->count();
            }
        }

        $occupancyRate = $capacityHours > 0
            ? min(100, (int) round(($bookedHours / $capacityHours) * 100))
            : 0;
        $recentBookings = $bookings->take(8);

        $sports = Sport::query()->orderBy('name')->get();
        $slotBlocks = SlotBlock::query()
            ->whereIn('court_id', $courtIds ?: [-1])
            ->whereDate('date', '>=', today())
            ->with('court')
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();
        $selectedVenueId = $request->integer('venue_id');
        $selectedVenue = $venues->firstWhere('id', $selectedVenueId) ?? $venues->first();

        return view('owner.dashboard', compact(
            'tab',
            'period',
            'venues',
            'payments',
            'paymentProofAvailable',
            'bookings',
            'recentBookings',
            'revenue',
            'occupancyRate',
            'capacityHours',
            'activeCourtCount',
            'sports',
            'slotBlocks',
            'selectedVenue',
        ));
    }
}
