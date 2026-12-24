<?php

namespace Database\Factories;

use App\Models\Mood;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Mood> */
class MoodFactory extends Factory
{
    /** @return array{name: string} */
    public function definition(): array
    {
        return ['name' => fake()->unique()->bothify('Mood-???-###')];
    }
}
