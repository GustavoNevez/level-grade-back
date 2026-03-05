<?php

namespace Database\Factories;

use App\Modules\School\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

class SchoolFactory extends Factory
{
    protected $model = School::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'plan_type' => fake()->randomElement(['free', 'basic', 'premium']),
            'settings_json' => null,
            'active' => true,
        ];
    }
}
