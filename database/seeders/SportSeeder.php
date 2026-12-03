<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SportSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        foreach ([
            ['name' => 'Futsal', 'slug' => 'futsal'],
            ['name' => 'Badminton', 'slug' => 'badminton'],
            ['name' => 'Mini Soccer', 'slug' => 'mini-soccer'],
        ] as $sport) {
            DB::table('sports')->updateOrInsert(
                ['slug' => $sport['slug']],
                $sport + ['created_at' => $now, 'updated_at' => $now]
            );
        }
    }
}
