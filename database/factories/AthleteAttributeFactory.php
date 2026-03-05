<?php

namespace Database\Factories;

use App\Modules\Athlete\Models\Athlete;
use App\Modules\Athlete\Models\AthleteAttribute;
use Illuminate\Database\Eloquent\Factories\Factory;

class AthleteAttributeFactory extends Factory
{
    protected $model = AthleteAttribute::class;

    public function definition(): array
    {
        return [
            'athlete_id' => Athlete::factory(),
            'speed' => fake()->numberBetween(0, 100),
            'technique' => fake()->numberBetween(0, 100),
            'tactical' => fake()->numberBetween(0, 100),
            'discipline' => fake()->numberBetween(0, 100),
            'academic_score' => fake()->randomFloat(2, 0, 10),
        ];
    }
}
