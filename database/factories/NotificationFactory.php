<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Notification\Models\Notification;
use Illuminate\Database\Eloquent\Factories\Factory;

class NotificationFactory extends Factory
{
    protected $model = Notification::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => fake()->randomElement(['level_up', 'badge_unlocked', 'monthly_report_ready']),
            'title' => fake()->sentence(),
            'body' => fake()->paragraph(),
            'data_json' => [],
            'read_at' => fake()->optional(0.3)->dateTime(),
        ];
    }
}
