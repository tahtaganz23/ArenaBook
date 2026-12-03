<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * 5 venue, 15 lapangan, jam operasional 7 hari per venue.
 */
class VenueSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $sport = DB::table('sports')->pluck('id', 'slug');

        $pricing = [
            'futsal' => ['price' => 120000, 'floors' => ['Vinyl', 'Sintetis']],
            'badminton' => ['price' => 50000, 'floors' => ['Karpet', 'Parquet']],
            'mini-soccer' => ['price' => 250000, 'floors' => ['Rumput Sintetis']],
        ];

        $venues = [
            ['name' => 'Arena Sawit Futsal Center', 'city' => 'Pekanbaru', 'address' => 'Jl. Soekarno-Hatta No. 45', 'courts' => ['futsal', 'futsal', 'mini-soccer']],
            ['name' => 'GOR Bulutangkis Riau Jaya', 'city' => 'Pekanbaru', 'address' => 'Jl. Sudirman No. 112', 'courts' => ['badminton', 'badminton', 'badminton']],
            ['name' => 'Dumai Sport Hall', 'city' => 'Dumai', 'address' => 'Jl. Jenderal Sudirman No. 8', 'courts' => ['futsal', 'badminton', 'mini-soccer']],
            ['name' => 'Siak Multi Sport Arena', 'city' => 'Siak', 'address' => 'Jl. Raja Kecik No. 21', 'courts' => ['futsal', 'futsal', 'badminton']],
            ['name' => 'Garuda Mini Soccer Park', 'city' => 'Pekanbaru', 'address' => 'Jl. Arifin Ahmad No. 77', 'courts' => ['mini-soccer', 'mini-soccer', 'futsal']],
        ];

        $facilities = ['Parkir luas', 'Kantin', 'Toilet', 'Musala', 'Ruang ganti', 'Wi-Fi', 'Tribun penonton'];
        $owners = DB::table('users')->where('role', 'owner')->orderBy('id')->pluck('id')->values();

        foreach ($venues as $i => $v) {
            $venueId = DB::table('venues')->insertGetId([
                'owner_id' => $owners[$i],
                'name' => $v['name'],
                'slug' => Str::slug($v['name']),
                'address' => $v['address'],
                'city' => $v['city'],
                'description' => "{$v['name']} menyediakan lapangan berkualitas dengan fasilitas lengkap dan harga terjangkau.",
                'facilities' => json_encode(collect($facilities)->shuffle()->take(5)->values()->all()),
                'photo' => null,
                'status' => 'approved',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($v['courts'] as $n => $slug) {
                $base = $pricing[$slug]['price'];
                DB::table('courts')->insert([
                    'venue_id' => $venueId,
                    'sport_id' => $sport[$slug],
                    'name' => 'Lapangan '.($n + 1),
                    'floor_type' => $pricing[$slug]['floors'][array_rand($pricing[$slug]['floors'])],
                    'price_per_hour' => $base,
                    'peak_price' => (int) (round($base * 1.25 / 1000) * 1000),
                    'peak_start_time' => '17:00:00',
                    'peak_end_time' => '21:00:00',
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            for ($d = 0; $d <= 6; $d++) {
                DB::table('operating_hours')->insert([
                    'venue_id' => $venueId,
                    'day_of_week' => $d,
                    'open_time' => in_array($d, [0, 6]) ? '07:00:00' : '08:00:00',
                    'close_time' => '23:00:00',
                    'is_closed' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
