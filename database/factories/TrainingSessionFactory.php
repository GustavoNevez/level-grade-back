<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\School\Models\School;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Database\Eloquent\Factories\Factory;

class TrainingSessionFactory extends Factory
{
    protected $model = TrainingSession::class;

    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'coach_id' => User::factory(),
            'date' => fake()->dateTimeBetween('now', '+1 month')->format('Y-m-d'),
            'time' => fake()->time('H:i'),
            'location' => fake()->optional()->address(),
            'notes' => fake()->optional()->sentence(),
            'status' => fake()->randomElement(['scheduled', 'completed', 'cancelled']),
        ];
    }
}
