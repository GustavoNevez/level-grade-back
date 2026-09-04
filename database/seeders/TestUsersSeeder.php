<?php

namespace Database\Seeders;

use App\Modules\Schedule\Models\Schedule;
use App\Modules\Schedule\Models\ScheduleSlot;
use App\Modules\School\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;

class TestUsersSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::firstOrCreate(
            ['name' => 'Level Grade Academy'],
            [
                'plan_type' => 'premium',
                'settings_json' => null,
                'active' => true,
            ]
        );

        $users = [
            [
                'name' => 'Super Administrador',
                'email' => 'superadmin@levelgrade.test',
                'password' => '123456',
                'role' => 'super_admin',
                'school_id' => null,
            ],
            [
                'name' => 'Administrador',
                'email' => 'admin@levelgrade.test',
                'password' => '123456',
                'role' => 'admin',
                'school_id' => $school->id,
            ],
            [
                'name' => 'Professor Teste',
                'email' => 'professor@levelgrade.test',
                'password' => '123456',
                'role' => 'coach',
                'school_id' => $school->id,
            ],
            [
                'name' => 'Aluno Teste',
                'email' => 'aluno@levelgrade.test',
                'password' => '123456',
                'role' => 'athlete',
                'school_id' => $school->id,
            ],
            [
                'name' => 'Pai Teste',
                'email' => 'pai@levelgrade.test',
                'password' => '123456',
                'role' => 'parent',
                'school_id' => $school->id,
            ],
        ];

        $usersByEmail = [];

        foreach ($users as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => bcrypt($data['password']),
                    'school_id' => $data['school_id'],
                    'role' => $data['role'],
                    'active' => true,
                ]
            );

            $updates = [];
            if ($user->role !== $data['role']) {
                $updates['role'] = $data['role'];
            }
            if ($user->school_id !== $data['school_id']) {
                $updates['school_id'] = $data['school_id'];
            }
            if (! $user->active) {
                $updates['active'] = true;
            }
            if ($user->invite_token !== null || $user->invite_expires_at !== null) {
                $updates['invite_token'] = null;
                $updates['invite_expires_at'] = null;
            }

            if ($updates !== []) {
                $user->update($updates);
            }

            if (! $user->hasRole($data['role'])) {
                $user->syncRoles([$data['role']]);
            }

            $usersByEmail[$data['email']] = $user->fresh();
        }

        /** @var \App\Models\User|null $coach */
        $coach = $usersByEmail['professor@levelgrade.test'] ?? null;
        if ($coach !== null) {
            $schedule = Schedule::firstOrCreate(
                [
                    'user_id' => $coach->id,
                    'title' => 'Treino Administrativo Base',
                ],
                [
                    'description' => 'Turma seedada para smoke local do Admin.',
                    'scheduled_at' => now()->addDay()->toDateString(),
                    'status' => 'confirmed',
                ]
            );

            ScheduleSlot::firstOrCreate(
                [
                    'schedule_id' => $schedule->id,
                    'start_time' => '18:00:00',
                    'end_time' => '19:00:00',
                ],
                ['is_available' => true]
            );
        }
    }
}
