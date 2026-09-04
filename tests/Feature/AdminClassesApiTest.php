<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Schedule\Models\Schedule;
use App\Modules\School\Models\School;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminClassesApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_admin_lists_only_schedules_from_own_school(): void
    {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();

        $admin = $this->makeUser('admin', $schoolA, 'admin-a@example.com');
        $coachA = $this->makeUser('coach', $schoolA, 'coach-a@example.com');
        $coachB = $this->makeUser('coach', $schoolB, 'coach-b@example.com');

        $sameSchoolSchedule = Schedule::factory()->create([
            'user_id' => $coachA->id,
            'title' => 'Turma Sub-12',
        ]);
        $adminSchoolSchedule = Schedule::factory()->create([
            'user_id' => $admin->id,
            'title' => 'Turma Admin School',
        ]);
        $otherSchoolSchedule = Schedule::factory()->create([
            'user_id' => $coachB->id,
            'title' => 'Turma Externa',
        ]);

        $response = $this
            ->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/schedules?per_page=50');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment([
                'id' => $sameSchoolSchedule->id,
                'title' => 'Turma Sub-12',
            ])
            ->assertJsonFragment([
                'id' => $adminSchoolSchedule->id,
                'title' => 'Turma Admin School',
            ])
            ->assertJsonMissing([
                'id' => $otherSchoolSchedule->id,
                'title' => 'Turma Externa',
            ]);
    }

    public function test_admin_can_create_school_scoped_schedule(): void
    {
        $school = School::factory()->create();
        $admin = $this->makeUser('admin', $school, 'admin@example.com');

        $response = $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/schedules', [
                'title' => 'Turma Sub-14',
                'description' => 'Primeira turma administrativa oficial.',
                'scheduled_at' => '2026-03-20',
                'status' => 'confirmed',
            ]);

        $response->assertCreated()
            ->assertJson([
                'title' => 'Turma Sub-14',
                'status' => 'confirmed',
                'user_id' => $admin->id,
            ]);

        $this->assertDatabaseHas('schedules', [
            'title' => 'Turma Sub-14',
            'user_id' => $admin->id,
        ]);
    }

    public function test_admin_can_edit_same_school_schedule_but_not_other_school_schedule(): void
    {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();

        $admin = $this->makeUser('admin', $schoolA, 'admin-a@example.com');
        $coachA = $this->makeUser('coach', $schoolA, 'coach-a@example.com');
        $coachB = $this->makeUser('coach', $schoolB, 'coach-b@example.com');

        $sameSchoolSchedule = Schedule::factory()->create([
            'user_id' => $coachA->id,
            'title' => 'Turma Local',
            'status' => 'pending',
        ]);
        $otherSchoolSchedule = Schedule::factory()->create([
            'user_id' => $coachB->id,
            'title' => 'Turma Remota',
            'status' => 'pending',
        ]);

        $this
            ->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/schedules/{$sameSchoolSchedule->id}", [
                'title' => 'Turma Local Atualizada',
                'status' => 'confirmed',
            ])
            ->assertOk()
            ->assertJson([
                'id' => $sameSchoolSchedule->id,
                'title' => 'Turma Local Atualizada',
                'status' => 'confirmed',
            ]);

        $this->assertDatabaseHas('schedules', [
            'id' => $sameSchoolSchedule->id,
            'title' => 'Turma Local Atualizada',
            'status' => 'confirmed',
        ]);

        $this
            ->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/schedules/{$otherSchoolSchedule->id}", [
                'title' => 'Nao deveria atualizar',
            ])
            ->assertForbidden();
    }

    private function makeUser(string $role, School $school, string $email): User
    {
        $user = User::factory()->create([
            'name' => ucfirst($role).' User',
            'email' => $email,
            'password' => Hash::make('password'),
            'school_id' => $school->id,
            'role' => $role,
            'active' => true,
        ]);

        $user->syncRoles([$role]);

        return $user;
    }
}
