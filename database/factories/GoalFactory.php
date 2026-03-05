<?php

namespace Database\Factories;

use App\Modules\Athlete\Models\Athlete;
use App\Modules\Goal\Models\Goal;
use Illuminate\Database\Eloquent\Factories\Factory;

class GoalFactory extends Factory
{
    protected $model = Goal::class;

    public function definition(): array
    {
        return [
            'athlete_id' => Athlete::factory(),
            'type' => fake()->randomElement(['grade', 'attendance', 'custom']),
            'target_value' => fake()->randomFloat(2, 5, 10),
            'reward_type' => fake()->randomElement(['money', 'gift', 'other']),
            'reward_value' => fake()->word(),
            'deadline' => fake()->optional()->dateTimeBetween('now', '+3 months'),
            'status' => fake()->randomElement(['active', 'achieved', 'expired', 'released']),
        ];
    }
}
