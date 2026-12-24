<?php

namespace Database\Seeders;

use App\Http\Catalogue;
use App\Models\Movie;
use Illuminate\Database\Seeder;

class MovieSeeder extends Seeder
{
    public function run(Catalogue $catalogue): void
    {
        foreach ($catalogue->handpicked()->only(config('cinema.spotlight')) as $id => $film) {
            Movie::rememberTitle($film['section'], $id, $film);
        }
    }
}
