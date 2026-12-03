<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\SlotBlock;
use App\Models\User;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class OwnerManagementService
{
    public function createVenue(User $owner, array $data): Venue
    {
        return $this->saveVenue($owner, new Venue, $data);
    }

    public function updateVenue(User $owner, Venue $venue, array $data): Venue
    {
        Gate::forUser($owner)->authorize('manage', $venue);

        return $this->saveVenue($owner, $venue, $data);
    }

    private function saveVenue(User $owner, Venue $venue, array $data): Venue
    {
        if ($venue->exists) {
            Gate::forUser($owner)->authorize('manage', $venue);
        }

        $uploadedPath = null;
        if (isset($data['photo'])) {
            $uploadedPath = $data['photo']->storeAs('venues', Str::uuid().'.'.$data['photo']->extension(), 'private');
            if ($uploadedPath === false) {
                throw new \RuntimeException('Foto venue gagal disimpan.');
            }
        }

        $previousPath = $venue->exists && is_string($venue->photo) && str_starts_with($venue->photo, 'venues/')
            ? $venue->photo
            : null;

        try {
            $venue = DB::transaction(function () use ($owner, $venue, $data, $uploadedPath): Venue {
                $venue->fill([
                    'name' => trim($data['name']),
                    'address' => trim($data['address']),
                    'city' => trim($data['city']),
                    'description' => $data['description'] ?? null,
                    'facilities' => collect(explode(',', (string) ($data['facilities'] ?? '')))
                        ->map(fn (string $facility): string => trim($facility))
                        ->filter()
                        ->unique()
                        ->values()
                        ->all(),
                ]);

                if (! $venue->exists) {
                    $venue->owner_id = $owner->id;
                    $venue->status = Venue::STATUS_PENDING;
                }

                if ($uploadedPath) {
                    $venue->photo = $uploadedPath;
                }

                $venue->save();

                return $venue;
            });
        } catch (Throwable $exception) {
            if ($uploadedPath) {
                Storage::disk('private')->delete($uploadedPath);
            }

            throw $exception;
        }

        if ($uploadedPath && $previousPath && $previousPath !== $uploadedPath) {
            Storage::disk('private')->delete($previousPath);
        }

        return $venue;
    }

    public function createCourt(User $owner, Venue $venue, array $data): Court
    {
        Gate::forUser($owner)->authorize('manage', $venue);

        return $venue->courts()->create($this->courtAttributes($data));
    }

    public function updateCourt(User $owner, Court $court, array $data): Court
    {
        Gate::forUser($owner)->authorize('manage', $court);
        $court->update($this->courtAttributes($data));

        return $court->fresh(['sport']);
    }

    private function courtAttributes(array $data): array
    {
        $peakConfigured = filled($data['peak_price'] ?? null);

        return [
            'name' => trim($data['name']),
            'sport_id' => (int) $data['sport_id'],
            'floor_type' => $data['floor_type'] ?? null,
            'price_per_hour' => (int) $data['price_per_hour'],
            'peak_price' => $peakConfigured ? (int) $data['peak_price'] : null,
            'peak_start_time' => $peakConfigured ? $data['peak_start_time'].':00' : null,
            'peak_end_time' => $peakConfigured ? $data['peak_end_time'].':00' : null,
            'is_active' => (bool) $data['is_active'],
        ];
    }

    public function updateOperatingHours(User $owner, Venue $venue, array $hours): void
    {
        Gate::forUser($owner)->authorize('manage', $venue);

        DB::transaction(function () use ($venue, $hours): void {
            foreach ($hours as $item) {
                $venue->operatingHours()->updateOrCreate(
                    ['day_of_week' => (int) $item['day_of_week']],
                    [
                        'open_time' => $item['open_time'].':00',
                        'close_time' => $item['close_time'].':00',
                        'is_closed' => (bool) $item['is_closed'],
                    ]
                );
            }
        });
    }

    public function createSlotBlock(User $owner, Court $court, array $data): SlotBlock
    {
        Gate::forUser($owner)->authorize('manage', $court);

        $date = $data['date'];
        $start = $data['start_time'].':00';
        $end = $data['end_time'].':00';

        $hours = OperatingHour::query()
            ->where('venue_id', $court->venue_id)
            ->where('day_of_week', Carbon::parse($date)->dayOfWeek)
            ->first();

        $open = $hours && ! $hours->is_closed ? substr($hours->open_time, 0, 5) : '07:00';
        $close = $hours && ! $hours->is_closed ? substr($hours->close_time, 0, 5) : '23:00';

        if (($hours && $hours->is_closed) || $data['start_time'] < $open || $data['end_time'] > $close) {
            throw ValidationException::withMessages([
                'start_time' => 'Waktu blokir harus berada dalam jam operasional venue.',
            ]);
        }

        $overlapsBooking = BookingSlot::query()
            ->where('court_id', $court->id)
            ->whereDate('date', $date)
            ->where('start_time', '>=', $start)
            ->where('start_time', '<', $end)
            ->whereHas('booking', fn ($query) => $query->whereIn('status', Booking::ACTIVE_STATUSES))
            ->exists();

        if ($overlapsBooking) {
            throw ValidationException::withMessages([
                'start_time' => 'Slot tidak dapat diblokir karena sudah memiliki pemesanan aktif.',
            ]);
        }

        $overlapsBlock = SlotBlock::query()
            ->where('court_id', $court->id)
            ->whereDate('date', $date)
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start)
            ->exists();

        if ($overlapsBlock) {
            throw ValidationException::withMessages([
                'start_time' => 'Rentang waktu ini beririsan dengan blokir yang sudah ada.',
            ]);
        }

        return $court->slotBlocks()->create([
            'date' => $date,
            'start_time' => $start,
            'end_time' => $end,
            'reason' => trim($data['reason']),
        ]);
    }

    public function deleteSlotBlock(User $owner, SlotBlock $slotBlock): void
    {
        $slotBlock->loadMissing('court.venue');
        Gate::forUser($owner)->authorize('manage', $slotBlock->court);
        $slotBlock->delete();
    }
}
