<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Sparring dibuat dari booking confirmed (BR-04) dan completed (status closed).
 */
class SparringSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $levels = ['pemula', 'menengah', 'mahir'];
        $playersNeeded = ['futsal' => 5, 'badminton' => 2, 'mini-soccer' => 7];
        $players = DB::table('users')->where('role', 'player')->pluck('id')->all();

        $base = fn () => DB::table('bookings')
            ->join('courts', 'courts.id', '=', 'bookings.court_id')
            ->join('sports', 'sports.id', '=', 'courts.sport_id')
            ->select('bookings.id', 'bookings.user_id', 'courts.sport_id', 'sports.slug');

        $upcoming = $base()->where('bookings.status', 'confirmed')
            ->where('bookings.date', '>=', today()->toDateString())
            ->inRandomOrder()->limit(10)->get();

        $finished = $base()->where('bookings.status', 'completed')
            ->inRandomOrder()->limit(5)->get();

        foreach ($upcoming as $i => $b) {
            $status = $i % 3 === 0 ? 'matched' : 'open';
            $this->makeSparring($b, $status, $levels, $playersNeeded, $players, $now);
        }

        foreach ($finished as $b) {
            $this->makeSparring($b, 'closed', $levels, $playersNeeded, $players, $now);
        }
    }

    private function makeSparring($b, string $status, array $levels, array $playersNeeded, array $players, $now): void
    {
        $sparringId = DB::table('sparrings')->insertGetId([
            'booking_id' => $b->id,
            'creator_id' => $b->user_id,
            'sport_id' => $b->sport_id,
            'level' => $levels[array_rand($levels)],
            'players_needed' => $playersNeeded[$b->slug] ?? 1,
            'cost_share' => random_int(0, 1) ? random_int(2, 10) * 10000 : null,
            'note' => 'Cari lawan sepadan, main santai dan sportif.',
            'status' => $status,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $candidates = collect($players)->reject(fn ($id) => $id === $b->user_id)->shuffle()->values();

        $requests = match ($status) {
            'open' => $candidates->take(random_int(0, 3))->map(fn ($id) => [$id, 'pending']),
            default => $candidates->take(2)->map(fn ($id, $k) => [$id, $k === 0 ? 'accepted' : 'rejected']),
        };

        foreach ($requests as [$userId, $reqStatus]) {
            DB::table('sparring_requests')->insert([
                'sparring_id' => $sparringId,
                'user_id' => $userId,
                'team_name' => 'Tim '.fake('id_ID')->lastName(),
                'message' => 'Kami siap bertanding, mohon diterima.',
                'status' => $reqStatus,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
