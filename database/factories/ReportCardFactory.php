<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Academic\Models\ReportCard;
use App\Modules\Athlete\Models\Athlete;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReportCardFactory extends Factory
{
    protected $model = ReportCard::class;

    public function definition(): array
    {
        $grades = [
            'Matemática' => fake()->randomFloat(1, 5, 10),
            'Português' => fake()->randomFloat(1, 5, 10),
            'Ciências' => fake()->randomFloat(1, 5, 10),
            'História' => fake()->randomFloat(1, 5, 10),
        ];

        return [
            'athlete_id' => Athlete::factory(),
            'period' => fake()->randomElement(['1º Bimestre', '2º Bimestre', '3º Bimestre', '4º Bimestre']),
            'year' => (int) fake()->year(),
            'grades_json' => $grades,
            'avg_grade' => round(array_sum($grades) / count($grades), 2),
            'inserted_by' => User::factory(),
        ];
    }
}
