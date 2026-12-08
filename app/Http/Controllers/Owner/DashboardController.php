<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\SlotBlock;
use App\Models\Sport;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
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
        $revenueByDate = $revenueBookings
            ->groupBy(fn (Booking $booking): string => $booking->date->toDateString())
            ->map(fn ($dayBookings): int => (int) $dayBookings->sum('total_price'));
        $dailyRevenue = collect();
        for ($date = $periodStart->copy(); $date->lte($periodEnd); $date->addDay()) {
            $isoDate = $date->toDateString();
            $dailyRevenue->push([
                'date' => $isoDate,
                'label' => $days === 1 ? 'Hari ini' : $date->format('d/m'),
                'revenue' => $revenueByDate->get($isoDate, 0),
            ]);
        }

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

        return Inertia::render('owner/Dashboard', [
            'tab' => $tab,
            'period' => $period,
            'metrics' => [
                'booking_count' => $bookings->count(),
                'revenue' => (int) $revenue,
                'occupancy_rate' => $occupancyRate,
                'capacity_hours' => $capacityHours,
                'active_courts' => $activeCourtCount,
                'pending_payments' => $payments->count(),
            ],
            'dailyRevenue' => $dailyRevenue,
            'venues' => $venues->map(fn (Venue $venue): array => [
                'id' => $venue->id,
                'name' => $venue->name,
                'slug' => $venue->slug,
                'address' => $venue->address,
                'city' => $venue->city,
                'description' => $venue->description,
                'facilities' => $venue->facilities ?? [],
                'photo_url' => $venue->photo_url,
                'status' => $venue->status,
                'booking_count' => (int) $venue->bookings_count,
                'operating_hours' => $venue->operatingHours->map(fn (OperatingHour $hours): array => [
                    'day_of_week' => $hours->day_of_week,
                    'open_time' => substr($hours->open_time, 0, 5),
                    'close_time' => substr($hours->close_time, 0, 5),
                    'is_closed' => $hours->is_closed,
                ])->values(),
                'courts' => $venue->courts->map(fn (Court $court): array => [
                    'id' => $court->id,
                    'name' => $court->name,
                    'sport_id' => $court->sport_id,
                    'sport' => $court->sport?->name,
                    'floor_type' => $court->floor_type,
                    'price_per_hour' => $court->price_per_hour,
                    'peak_price' => $court->peak_price,
                    'peak_start_time' => $court->peak_start_time ? substr($court->peak_start_time, 0, 5) : null,
                    'peak_end_time' => $court->peak_end_time ? substr($court->peak_end_time, 0, 5) : null,
                    'is_active' => $court->is_active,
                    'booking_count' => $bookings->where('court_id', $court->id)->count(),
                    'revenue' => (int) $bookings
                        ->where('court_id', $court->id)
                        ->whereIn('status', [Booking::STATUS_CONFIRMED, Booking::STATUS_COMPLETED])
                        ->sum('total_price'),
                ])->values(),
            ])->values(),
            'sports' => $sports->map(fn (Sport $sport): array => [
                'id' => $sport->id,
                'name' => $sport->name,
            ])->values(),
            'payments' => $payments->map(fn (Booking $booking): array => [
                'id' => $booking->id,
                'code' => $booking->code,
                'date' => $booking->date->toDateString(),
                'start_time' => substr((string) $booking->start_time, 0, 5),
                'end_time' => substr((string) $booking->end_time, 0, 5),
                'total_price' => (int) $booking->total_price,
                'player' => [
                    'name' => $booking->user?->name,
                    'phone' => $booking->user?->phone,
                ],
                'court' => $booking->court?->name,
                'venue' => $booking->court?->venue?->name,
                'proof_url' => $paymentProofAvailable[$booking->id] ? $booking->payment?->proof_url : null,
                'note' => $booking->payment?->note,
            ])->values(),
            'recentBookings' => $recentBookings->map(fn (Booking $booking): array => [
                'code' => $booking->code,
                'player' => $booking->user?->name,
                'court' => $booking->court?->name,
                'venue' => $booking->court?->venue?->name,
                'date' => $booking->date->toDateString(),
                'start_time' => substr((string) $booking->start_time, 0, 5),
                'end_time' => substr((string) $booking->end_time, 0, 5),
                'status' => $booking->status,
                'total_price' => (int) $booking->total_price,
            ])->values(),
            'courtPerformance' => $venues->flatMap(fn (Venue $venue) => $venue->courts->map(fn (Court $court): array => [
                'id' => $court->id,
                'name' => $court->name,
                'venue' => $venue->name,
                'sport' => $court->sport?->name,
                'price_per_hour' => $court->price_per_hour,
                'booking_count' => $bookings
                    ->where('court_id', $court->id)
                    ->whereIn('status', [Booking::STATUS_CONFIRMED, Booking::STATUS_COMPLETED])
                    ->count(),
                'revenue' => (int) $bookings
                    ->where('court_id', $court->id)
                    ->whereIn('status', [Booking::STATUS_CONFIRMED, Booking::STATUS_COMPLETED])
                    ->sum('total_price'),
            ]))->values(),
            'slotBlocks' => $slotBlocks->map(fn (SlotBlock $block): array => [
                'id' => $block->id,
                'court_id' => $block->court_id,
                'court' => $block->court?->name,
                'date' => $block->date->toDateString(),
                'start_time' => substr((string) $block->start_time, 0, 5),
                'end_time' => substr((string) $block->end_time, 0, 5),
                'reason' => $block->reason,
            ])->values(),
            'selectedVenueId' => $selectedVenue?->id,
        ]);
    }
}
