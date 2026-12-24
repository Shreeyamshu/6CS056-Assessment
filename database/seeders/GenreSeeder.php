<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GenreSeeder extends Seeder
{
    public function run(): void
    {
        $titles = collect(config('cinema.films'))->union(config('shows.tv-series'))->union(config('shows.anime'));
        foreach ($titles->pluck('genres')->flatten()->unique()->sort() as $genre) {
            DB::table('genres')->insertOrIgnore(['name' => $genre, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
}
