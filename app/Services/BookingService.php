<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\SlotBlock;
use App\Models\Sparring;
use App\Models\User;
use App\Notifications\ArenaNotification;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public const DEFAULT_PEAK_START = 18;

    public const DEFAULT_PEAK_END = 22;

    /**
     * Ambil informasi jam operasional venue pada tanggal tertentu.
     *
     * @return array{open_time: int, close_time: int, is_closed: bool}
     */
    public function getDayOperatingHours(int $venueId, string $isoDate): array
    {
        $dayOfWeek = Carbon::parse($isoDate)->dayOfWeek;

        $oh = OperatingHour::where('venue_id', $venueId)
            ->where('day_of_week', $dayOfWeek)
            ->first();

        if (! $oh) {
            return [
                'open_time' => 7,
                'close_time' => 23,
                'is_closed' => false,
            ];
        }

        return [
            'open_time' => (int) substr($oh->open_time, 0, 2),
            'close_time' => (int) substr($oh->close_time, 0, 2),
            'is_closed' => (bool) $oh->is_closed,
        ];
    }

    /**
     * Evaluasi seluruh slot jam untuk satu lapangan pada tanggal tertentu.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCourtDaySlots(Court $court, string $isoDate): array
    {
        $this->expireStaleBookingsForCourtDate($court->id, $isoDate);

        $hoursInfo = $this->getDayOperatingHours($court->venue_id, $isoDate);

        if ($hoursInfo['is_closed'] || ! $court->is_active) {
            return [];
        }

        $today = now()->toDateString();
        $currentHour = (int) now()->format('G');

        $slotsTaken = BookingSlot::query()
            ->with('booking:id,code,status,expires_at')
            ->where('court_id', $court->id)
            ->whereDate('date', $isoDate)
            ->get()
            ->filter(function (BookingSlot $slot): bool {
                $booking = $slot->booking;

                return $booking && in_array($booking->status, Booking::ACTIVE_STATUSES, true);
            })
            ->keyBy(fn (BookingSlot $slot): int => (int) substr($slot->start_time, 0, 2));

        $blocks = SlotBlock::query()
            ->where('court_id', $court->id)
            ->whereDate('date', $isoDate)
            ->get();

        $peakStart = $court->peak_start_time ? (int) substr($court->peak_start_time, 0, 2) : self::DEFAULT_PEAK_START;
        $peakEnd = $court->peak_end_time ? (int) substr($court->peak_end_time, 0, 2) : self::DEFAULT_PEAK_END;

        $evaluated = [];

        for ($h = $hoursInfo['open_time']; $h < $hoursInfo['close_time']; $h++) {
            $timeStr = sprintf('%02d:00', $h);
            $label = sprintf('%02d:00 – %02d:00', $h, $h + 1);
            $isPast = $isoDate < $today || ($isoDate === $today && $h <= $currentHour);
            $isPeak = $court->peak_price && $h >= $peakStart && $h < $peakEnd;
            $price = $court->priceAt($timeStr);

            $matchingBlock = $blocks->first(fn (SlotBlock $sb): bool => $sb->covers($timeStr));
            $matchingSlot = $slotsTaken->get($h);

            $state = 'available';
            $reason = null;

            if ($matchingBlock) {
                $state = 'blocked';
                $reason = $matchingBlock->reason ?: 'Diblokir pemilik venue';
            } elseif ($matchingSlot) {
                $state = 'booked';
                $reason = 'Sudah dipesan ('.$matchingSlot->booking->code.')';
            } elseif ($isPast) {
                $state = 'past';
                $reason = 'Waktu sudah lewat';
            }

            $evaluated[] = [
                'hour' => $h,
                'label' => $label,
                'price' => $price,
                'is_peak' => $isPeak,
                'state' => $state,
                'reason' => $reason,
            ];
        }

        return $evaluated;
    }

    /**
     * Buat pemesanan baru dengan transaksi DB & kunci slot per jam (BR-01 s.d. BR-03, BR-07).
     *
     * @param  array<int, int|string>  $hours
     *
     * @throws ValidationException
     */
    public function createBooking(User $player, Court $court, string $isoDate, array $hours): Booking
    {
        if (! $player->isPlayer()) {
            throw ValidationException::withMessages([
                'hours' => 'Hanya akun dengan peran Pemain yang dapat memesan lapangan.',
            ]);
        }

        $court->loadMissing('venue');

        if (! $court->is_active) {
            throw ValidationException::withMessages([
                'court_id' => 'Lapangan sedang nonaktif dan tidak dapat dipesan.',
            ]);
        }

        if (! $court->venue || ! $court->venue->isApproved()) {
            throw ValidationException::withMessages([
                'court_id' => 'Venue ini belum disetujui untuk menerima pemesanan.',
            ]);
        }

        $sortedHours = collect($hours)
            ->map(fn ($h): int => (int) $h)
            ->unique()
            ->sort()
            ->values()
            ->all();

        if (count($sortedHours) === 0) {
            throw ValidationException::withMessages([
                'hours' => 'Pilih minimal 1 slot jam yang tersedia.',
            ]);
        }

        for ($i = 1; $i < count($sortedHours); $i++) {
            if ($sortedHours[$i] !== $sortedHours[$i - 1] + 1) {
                throw ValidationException::withMessages([
                    'hours' => 'Pemesanan multi-jam harus memilih jam yang berurutan.',
                ]);
            }
        }

        $hoursInfo = $this->getDayOperatingHours($court->venue_id, $isoDate);
        if ($hoursInfo['is_closed']) {
            throw ValidationException::withMessages([
                'date' => 'Venue tutup pada tanggal yang dipilih.',
            ]);
        }

        $today = now()->toDateString();
        $currentHour = (int) now()->format('G');

        foreach ($sortedHours as $h) {
            if ($h < $hoursInfo['open_time'] || $h >= $hoursInfo['close_time']) {
                throw ValidationException::withMessages([
                    'hours' => sprintf('Jam %02d:00 berada di luar jam operasional venue.', $h),
                ]);
            }

            if ($isoDate < $today || ($isoDate === $today && $h <= $currentHour)) {
                throw ValidationException::withMessages([
                    'hours' => sprintf('Slot jam %02d:00 sudah lewat dan tidak dapat dipesan.', $h),
                ]);
            }
        }

        $startTime = sprintf('%02d:00:00', $sortedHours[0]);
        $endTime = sprintf('%02d:00:00', $sortedHours[count($sortedHours) - 1] + 1);

        try {
            $booking = DB::transaction(function () use ($player, $court, $isoDate, $sortedHours, $startTime, $endTime): Booking {
                // Bersihkan booking pending yang sudah kedaluwarsa sebelum validasi bentrok (BR-03).
                $this->expireStaleBookingsForCourtDate($court->id, $isoDate);

                // Cek blokir slot manual (FR-09) dengan kunci baris.
                $blocks = SlotBlock::query()
                    ->where('court_id', $court->id)
                    ->whereDate('date', $isoDate)
                    ->lockForUpdate()
                    ->get();

                foreach ($sortedHours as $h) {
                    $timeStr = sprintf('%02d:00', $h);
                    $blocking = $blocks->first(fn (SlotBlock $sb): bool => $sb->covers($timeStr));
                    if ($blocking) {
                        throw ValidationException::withMessages([
                            'hours' => sprintf('Slot %02d:00–%02d:00 diblokir (%s).', $h, $h + 1, $blocking->reason ?: 'Perawatan'),
                        ]);
                    }
                }

                // Cek bentrok slot aktif di database (BR-01).
                $slotTimes = array_map(fn (int $h): string => sprintf('%02d:00:00', $h), $sortedHours);
                $existingSlot = BookingSlot::query()
                    ->where('court_id', $court->id)
                    ->whereDate('date', $isoDate)
                    ->whereIn('start_time', $slotTimes)
                    ->lockForUpdate()
                    ->first();

                if ($existingSlot) {
                    throw ValidationException::withMessages([
                        'hours' => 'Salah satu slot jam baru saja dipesan oleh pengguna lain. Silakan pilih jam lain.',
                    ]);
                }

                $totalPrice = 0;
                foreach ($sortedHours as $h) {
                    $totalPrice += $court->priceAt(sprintf('%02d:00', $h));
                }

                $booking = Booking::create([
                    'code' => $this->generateUniqueCode(),
                    'user_id' => $player->id,
                    'court_id' => $court->id,
                    'date' => $isoDate,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'total_price' => $totalPrice,
                    'status' => Booking::STATUS_PENDING,
                    'expires_at' => now()->addMinutes(Booking::PAYMENT_WINDOW_MINUTES),
                ]);

                foreach ($sortedHours as $h) {
                    BookingSlot::create([
                        'booking_id' => $booking->id,
                        'court_id' => $court->id,
                        'date' => $isoDate,
                        'start_time' => sprintf('%02d:00:00', $h),
                    ]);
                }

                return $booking;
            });
        } catch (QueryException $e) {
            // Tangkap pelanggaran unique constraint jika terjadi race condition bersamaan.
            if ($this->isUniqueConstraintViolation($e)) {
                throw ValidationException::withMessages([
                    'hours' => 'Slot jam tersebut baru saja dikunci oleh pemesan lain. Silakan pilih slot lain.',
                ]);
            }

            throw $e;
        }

        $player->notify(new ArenaNotification(
            'Pemesanan Dibuat',
            "Kode booking {$booking->code} berhasil dibuat. Unggah bukti transfer dalam 60 menit.",
            'booking',
            route('player.workspace')
        ));

        return $booking;
    }

    /**
     * Batalkan pemesanan (FR-17, FR-27) dan bebaskan slot (BR-01).
     */
    public function cancelBooking(User $player, Booking $booking, ?string $reason = null): Booking
    {
        return DB::transaction(function () use ($player, $booking, $reason): Booking {
            /** @var Booking $locked */
            $locked = Booking::query()
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            $locked->load(['sparring.requests.user', 'user']);

            if ($locked->user_id !== $player->id) {
                throw ValidationException::withMessages([
                    'booking' => 'Pemesanan ini bukan milik Anda.',
                ]);
            }

            if (! in_array($locked->status, Booking::ACTIVE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'booking' => 'Pemesanan ini tidak dapat dibatalkan.',
                ]);
            }

            if ($locked->status === Booking::STATUS_CONFIRMED && ! $locked->isCancellable()) {
                throw ValidationException::withMessages([
                    'booking' => 'Pemesanan terkonfirmasi hanya dapat dibatalkan paling lambat 3 jam sebelum jadwal main.',
                ]);
            }

            $locked->update([
                'status' => Booking::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancel_reason' => $reason ?: 'Dibatalkan oleh pemain.',
            ]);

            BookingSlot::where('booking_id', $locked->id)->delete();

            $sparring = $locked->sparring;
            if ($sparring && in_array($sparring->status, [Sparring::STATUS_OPEN, Sparring::STATUS_MATCHED], true)) {
                $sparring->update(['status' => Sparring::STATUS_CANCELLED]);

                foreach ($sparring->requests as $request) {
                    if ($request->user) {
                        $request->user->notify(new ArenaNotification(
                            'Sparring Dibatalkan',
                            "Jadwal sparring {$sparring->team_name} dibatalkan karena pemesanan lapangan dibatalkan.",
                            'sparring',
                            route('sparrings.index')
                        ));
                    }
                }
            }

            return $locked->fresh(['court.venue', 'sparring', 'payment']);
        });
    }

    public function expireStaleBookingsForCourtDate(?int $courtId = null, ?string $isoDate = null): int
    {
        return DB::transaction(function () use ($courtId, $isoDate): int {
            $query = Booking::shouldExpire();

            if ($courtId !== null) {
                $query->where('court_id', $courtId);
            }
            if ($isoDate !== null) {
                $query->whereDate('date', $isoDate);
            }

            $expiredBookings = $query->lockForUpdate()->with('user')->get();
            foreach ($expiredBookings as $booking) {
                $booking->update(['status' => Booking::STATUS_EXPIRED]);
                $booking->slots()->delete();
                $booking->user?->notify(new ArenaNotification(
                    'Pemesanan Kedaluwarsa',
                    "Batas waktu pembayaran untuk {$booking->code} telah berakhir dan slot sudah dilepas.",
                    'booking',
                    route('player.workspace', ['status' => 'expired'])
                ));
            }

            return $expiredBookings->count();
        });
    }

    private function generateUniqueCode(): string
    {
        do {
            $code = 'ARN-'.strtoupper(Str::random(8));
        } while (Booking::where('code', $code)->exists());

        return $code;
    }

    private function isUniqueConstraintViolation(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? '';
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        return $sqlState === '23000' || $sqlState === '23505' || $driverCode === 1062 || $driverCode === 19;
    }
}
