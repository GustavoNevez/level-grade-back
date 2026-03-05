<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Athlete\Models\Athlete;
use Illuminate\Database\Eloquent\Factories\Factory;

class AthleteFactory extends Factory
{
    protected $model = Athlete::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'dob' => fake()->dateTimeBetween('-18 years', '-8 years')->format('Y-m-d'),
            'position' => fake()->randomElement(['Goleiro', 'Zagueiro', 'Meio-campo', 'Atacante', null]),
            'xp_total' => fake()->numberBetween(0, 5000),
            'level' => fake()->numberBetween(1, 5),
        ];
    }
}
