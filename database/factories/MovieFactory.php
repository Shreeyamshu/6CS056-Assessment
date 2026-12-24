<?php

namespace Database\Factories;

use App\Models\Movie;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Movie> */
class MovieFactory extends Factory
{
    /** @return array{section:string, catalogue_id:string, title:string, year:int} */
    public function definition(): array
    {
        return [
            'section' => 'movies',
            'catalogue_id' => 'tmdb-'.fake()->unique()->numberBetween(10000, 999999),
            'title' => fake()->sentence(3),
            'year' => fake()->numberBetween(1960, 2025),
        ];
    }
}
