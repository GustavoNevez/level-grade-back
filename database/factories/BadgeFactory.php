<?php

namespace Database\Factories;

use App\Modules\Gamification\Models\Badge;
use Illuminate\Database\Eloquent\Factories\Factory;

class BadgeFactory extends Factory
{
    protected $model = Badge::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => ucfirst($name),
            'slug' => fake()->unique()->slug(),
            'description' => fake()->sentence(),
            'icon_url' => fake()->optional()->url(),
            'category' => fake()->randomElement(['attendance', 'academic', 'goals', 'tenure', 'composite']),
            'condition_json' => ['type' => 'attendance_count', 'value' => 1],
            'xp_reward' => 200,
        ];
    }
}
