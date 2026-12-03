<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * 100 pemesanan tanpa bentrok + booking_slots + payments + beberapa slot_blocks.
 */
class BookingSeeder extends Seeder
{
    private const TARGET = 100;

    public function run(): void
    {
        $now = now();
        $today = Carbon::today();

        $courts = DB::table('courts')
            ->join('venues', 'venues.id', '=', 'courts.venue_id')
            ->select('courts.*', 'venues.owner_id')
            ->get();

        $players = DB::table('users')->where('role', 'player')->pluck('id')->all();

        $hours = DB::table('operating_hours')->get()
            ->groupBy('venue_id')
            ->map(fn ($rows) => $rows->keyBy('day_of_week'));

        $used = []; // "court|date|hour" => true

        // --- Blokir slot oleh pemilik (6 buah, hari mendatang) ---
        for ($b = 0; $b < 6; $b++) {
            $court = $courts->random();
            $date = $today->copy()->addDays(random_int(1, 14));
            $hour = random_int(9, 20);
            $key = "{$court->id}|{$date->toDateString()}|{$hour}";
            if (isset($used[$key])) {
                continue;
            }
            $used[$key] = true;

            DB::table('slot_blocks')->insert([
                'court_id' => $court->id,
                'date' => $date->toDateString(),
                'start_time' => sprintf('%02d:00:00', $hour),
                'end_time' => sprintf('%02d:00:00', $hour + 1),
                'reason' => ['Perawatan lapangan', 'Acara internal', 'Turnamen internal'][array_rand([0, 1, 2])],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // --- Pemesanan ---
        $codes = [];
        $created = 0;
        $attempts = 0;

        while ($created < self::TARGET && $attempts++ < 5000) {
            $court = $courts->random();
            $date = $today->copy()->addDays(random_int(-30, 14));
            $oh = $hours[$court->venue_id][$date->dayOfWeek] ?? null;
            if (! $oh || $oh->is_closed) {
                continue;
            }

            $openH = (int) substr($oh->open_time, 0, 2);
            $closeH = (int) substr($oh->close_time, 0, 2);
            $duration = random_int(1, 3);
            if ($closeH - $openH < $duration) {
                continue;
            }

            $startH = random_int($openH, $closeH - $duration);
            $slotHours = range($startH, $startH + $duration - 1);

            foreach ($slotHours as $h) {
                if (isset($used["{$court->id}|{$date->toDateString()}|{$h}"])) {
                    continue 2;
                }
            }

            $start = $date->copy()->setTime($startH, 0);
            $end = $start->copy()->addHours($duration);
            $isPast = $end->isPast();

            // Status
            if ($isPast) {
                $status = $this->weighted(['completed' => 78, 'cancelled' => 12, 'expired' => 10]);
            } else {
                $status = $this->weighted(['pending' => 15, 'paid' => 25, 'confirmed' => 60]);
            }

            // Total harga (BR-07, tarif peak hour bila ada)
            $total = 0;
            foreach ($slotHours as $h) {
                $isPeak = $court->peak_price
                    && $h >= (int) substr($court->peak_start_time, 0, 2)
                    && $h < (int) substr($court->peak_end_time, 0, 2);
                $total += $isPeak ? $court->peak_price : $court->price_per_hour;
            }

            // Kode unik
            do {
                $code = 'ARN-'.strtoupper(Str::random(8));
            } while (isset($codes[$code]));
            $codes[$code] = true;

            // Timestamp
            if ($status === 'pending') {
                $createdAt = $now->copy()->subMinutes(random_int(1, 40));
            } elseif ($isPast) {
                $createdAt = $start->copy()->subDays(random_int(1, 5));
            } else {
                $createdAt = $now->copy()->subMinutes(random_int(60, 2000));
            }

            $expiresAt = in_array($status, ['pending', 'expired'], true)
                ? $createdAt->copy()->addMinutes(60)
                : null;

            $bookingId = DB::table('bookings')->insertGetId([
                'code' => $code,
                'user_id' => $players[array_rand($players)],
                'court_id' => $court->id,
                'date' => $date->toDateString(),
                'start_time' => $start->format('H:i:s'),
                'end_time' => $end->format('H:i:s'),
                'total_price' => $total,
                'status' => $status,
                'expires_at' => $expiresAt,
                'cancelled_at' => $status === 'cancelled' ? $createdAt->copy()->addHours(2) : null,
                'cancel_reason' => $status === 'cancelled' ? 'Dibatalkan oleh pemain' : null,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            // Kunci slot hanya untuk booking aktif/selesai
            if (in_array($status, ['pending', 'paid', 'confirmed', 'completed'], true)) {
                foreach ($slotHours as $h) {
                    $used["{$court->id}|{$date->toDateString()}|{$h}"] = true;
                    DB::table('booking_slots')->insert([
                        'booking_id' => $bookingId,
                        'court_id' => $court->id,
                        'date' => $date->toDateString(),
                        'start_time' => sprintf('%02d:00:00', $h),
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ]);
                }
            }

            // Pembayaran
            $payment = match (true) {
                $status === 'paid' => ['status' => 'pending', 'verified' => false],
                in_array($status, ['confirmed', 'completed'], true) => ['status' => 'verified', 'verified' => true],
                $status === 'cancelled' && random_int(0, 1) === 1 => ['status' => 'rejected', 'verified' => true],
                default => null,
            };

            if ($payment) {
                DB::table('payments')->insert([
                    'booking_id' => $bookingId,
                    'proof_path' => 'payments/demo-proof.jpg',
                    'status' => $payment['status'],
                    'verified_by' => $payment['verified'] ? $court->owner_id : null,
                    'note' => $payment['status'] === 'rejected' ? 'Nominal transfer tidak sesuai' : null,
                    'verified_at' => $payment['verified'] ? $createdAt->copy()->addMinutes(30) : null,
                    'created_at' => $createdAt->copy()->addMinutes(10),
                    'updated_at' => $createdAt->copy()->addMinutes(30),
                ]);
            }

            $created++;
        }
    }

    private function weighted(array $weights): string
    {
        $r = random_int(1, array_sum($weights));
        foreach ($weights as $key => $w) {
            if (($r -= $w) <= 0) {
                return $key;
            }
        }

        return array_key_first($weights);
    }
}
