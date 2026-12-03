<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SportSeeder::class,
            UserSeeder::class,
            VenueSeeder::class,
            BookingSeeder::class,
            SparringSeeder::class,
            ReviewSeeder::class,
        ]);
    }
}
