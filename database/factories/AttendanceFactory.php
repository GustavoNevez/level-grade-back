<?php

namespace Database\Factories;

use App\Modules\Athlete\Models\Athlete;
use App\Modules\Training\Models\Attendance;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Database\Eloquent\Factories\Factory;

class AttendanceFactory extends Factory
{
    protected $model = Attendance::class;

    public function definition(): array
    {
        return [
            'session_id' => TrainingSession::factory(),
            'athlete_id' => Athlete::factory(),
            'present' => fake()->boolean(80),
            'justified' => fake()->boolean(20),
            'note' => fake()->optional()->sentence(),
            'is_highlight' => fake()->boolean(10),
        ];
    }
}
