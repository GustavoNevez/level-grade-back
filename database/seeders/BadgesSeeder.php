<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BadgesSeeder extends Seeder
{
    public function run(): void
    {
        $badges = [
            [
                'name' => 'Primeiro Treino',
                'slug' => 'primeiro-treino',
                'description' => 'Completou o primeiro treino',
                'icon_url' => null,
                'category' => 'attendance',
                'condition_json' => json_encode(['type' => 'first_training', 'attendance_count' => 1]),
                'xp_reward' => 200,
            ],
            [
                'name' => 'Nota 10!',
                'slug' => 'nota-10',
                'description' => 'Tirou nota 10 em alguma disciplina',
                'icon_url' => null,
                'category' => 'academic',
                'condition_json' => json_encode(['type' => 'grade_10']),
                'xp_reward' => 200,
            ],
            [
                'name' => 'Craque dos Estudos',
                'slug' => 'craque-dos-estudos',
                'description' => 'Média geral maior ou igual a 9.0',
                'icon_url' => null,
                'category' => 'academic',
                'condition_json' => json_encode(['type' => 'avg_9', 'min_avg' => 9.0]),
                'xp_reward' => 200,
            ],
            [
                'name' => 'Presença Perfeita',
                'slug' => 'presenca-perfeita',
                'description' => '100% de presença nos últimos 2 meses',
                'icon_url' => null,
                'category' => 'attendance',
                'condition_json' => json_encode(['type' => 'perfect_attendance_2months', 'months' => 2]),
                'xp_reward' => 200,
            ],
            [
                'name' => 'Meta Cumprida',
                'slug' => 'meta-cumprida',
                'description' => 'Atingiu a primeira meta',
                'icon_url' => null,
                'category' => 'goals',
                'condition_json' => json_encode(['type' => 'first_goal', 'achieved_count' => 1]),
                'xp_reward' => 200,
            ],
            [
                'name' => 'Campeão de Metas',
                'slug' => 'campeao-de-metas',
                'description' => '3 metas consecutivas atingidas',
                'icon_url' => null,
                'category' => 'goals',
                'condition_json' => json_encode(['type' => '3_goals_streak', 'streak' => 3]),
                'xp_reward' => 200,
            ],
            [
                'name' => 'Veterano',
                'slug' => 'veterano',
                'description' => 'Atleta há mais de 6 meses',
                'icon_url' => null,
                'category' => 'tenure',
                'condition_json' => json_encode(['type' => 'veteran_6months', 'months' => 6]),
                'xp_reward' => 200,
            ],
            [
                'name' => '100 Treinos',
                'slug' => '100-treinos',
                'description' => 'Completou 100 treinos',
                'icon_url' => null,
                'category' => 'attendance',
                'condition_json' => json_encode(['type' => '100_trainings', 'attendance_count' => 100]),
                'xp_reward' => 200,
            ],
            [
                'name' => 'Atleta Completo',
                'slug' => 'atleta-completo',
                'description' => 'Atributos equilibrados e boas notas',
                'icon_url' => null,
                'category' => 'composite',
                'condition_json' => json_encode(['type' => 'complete_athlete']),
                'xp_reward' => 200,
            ],
            [
                'name' => 'Destaque do Time',
                'slug' => 'destaque-do-time',
                'description' => 'Foi destaque em um treino',
                'icon_url' => null,
                'category' => 'attendance',
                'condition_json' => json_encode(['type' => 'highlight', 'is_highlight' => true]),
                'xp_reward' => 200,
            ],
        ];

        foreach ($badges as $badge) {
            DB::table('badges')->updateOrInsert(
                ['slug' => $badge['slug']],
                array_merge($badge, ['created_at' => now(), 'updated_at' => now()])
            );
        }
    }
}
