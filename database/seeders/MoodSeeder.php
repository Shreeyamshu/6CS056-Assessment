<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MoodSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('cinema.moods') as $tag) {
            DB::table('moods')->insertOrIgnore([
                'name' => $tag, 'original_tag' => $tag, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
