<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Akun demo (password semua: "password")
 *  - admin@arenabook.test
 *  - owner1..owner5@arenabook.test
 *  - player1..player24@arenabook.test
 * Total 30 pengguna.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $password = Hash::make('password');
        $faker = fake('id_ID');

        $rows = [[
            'name' => 'Admin ArenaBook',
            'email' => 'admin@arenabook.test',
            'role' => 'admin',
            'phone' => '081200000000',
        ]];

        for ($i = 1; $i <= 5; $i++) {
            $rows[] = [
                'name' => $faker->name(),
                'email' => "owner{$i}@arenabook.test",
                'role' => 'owner',
                'phone' => '0812'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT),
            ];
        }

        for ($i = 1; $i <= 24; $i++) {
            $rows[] = [
                'name' => $faker->name(),
                'email' => "player{$i}@arenabook.test",
                'role' => 'player',
                'phone' => '0813'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT),
            ];
        }

        foreach ($rows as $row) {
            DB::table('users')->updateOrInsert(
                ['email' => $row['email']],
                $row + [
                    'email_verified_at' => $now,
                    'password' => $password,
                    'is_active' => true,
                    'remember_token' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        // Level permainan per olahraga untuk setiap pemain (FR-04)
        $sportIds = DB::table('sports')->pluck('id')->all();
        $levels = ['pemula', 'menengah', 'mahir'];

        foreach (DB::table('users')->where('role', 'player')->pluck('id') as $userId) {
            $picked = collect($sportIds)->shuffle()->take(random_int(1, 2))->values();
            foreach ($picked as $idx => $sportId) {
                DB::table('user_sport_levels')->updateOrInsert(
                    ['user_id' => $userId, 'sport_id' => $sportId],
                    [
                        'level' => $levels[array_rand($levels)],
                        'is_favorite' => $idx === 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }
        }
    }
}
