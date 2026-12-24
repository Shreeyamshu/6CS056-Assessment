<?php

namespace Database\Seeders;

use App\Models\Movie;
use App\Models\Review;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(MovieSeeder::class);
        foreach (Movie::whereIn('catalogue_id', config('cinema.spotlight'))->get() as $movie) {
            Review::factory()->for($movie)->count(2)->create();
        }
    }
}
