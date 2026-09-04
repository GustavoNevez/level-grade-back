<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\School\Models\School;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUsersApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_admin_lists_only_users_from_own_school_with_predictable_status(): void
    {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();

        $admin = $this->makeUser('admin', $schoolA, 'admin-a@example.com');
        $coach = $this->makeUser('coach', $schoolA, 'coach-a@example.com');
        $invitedCoach = $this->makeUser('coach', $schoolA, 'coach-pending@example.com', [
            'active' => false,
            'invite_token' => 'PENDINGINVITE1234567890ABCDEF1234',
            'invite_expires_at' => now()->addDays(3),
        ]);
        $otherSchoolCoach = $this->makeUser('coach', $schoolB, 'coach-b@example.com');

        $response = $this
            ->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/users');

        $response->assertOk()
            ->assertJsonCount(3)
            ->assertJsonFragment([
                'email' => $coach->email,
                'school_id' => $schoolA->id,
                'status' => 'active',
            ])
            ->assertJsonFragment([
                'email' => $invitedCoach->email,
                'school_id' => $schoolA->id,
                'status' => 'invited',
            ])
            ->assertJsonMissing([
                'email' => $otherSchoolCoach->email,
            ]);
    }

    public function test_admin_can_toggle_user_active_and_revoke_tokens(): void
    {
        $school = School::factory()->create();
        $admin = $this->makeUser('admin', $school, 'admin@example.com');
        $coach = $this->makeUser('coach', $school, 'coach@example.com');
        $coach->createToken('api-token');

        $response = $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/users/{$coach->id}", [
                'active' => false,
            ]);

        $response->assertOk()
            ->assertJson([
                'email' => $coach->email,
                'active' => false,
                'status' => 'inactive',
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $coach->id,
            'active' => false,
        ]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_admin_can_create_school_scoped_invite_for_coach(): void
    {
        $school = School::factory()->create();
        $admin = $this->makeUser('admin', $school, 'admin@example.com');

        $response = $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users/invite', [
                'email' => 'new-coach@example.com',
                'role' => 'coach',
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.user.email', 'new-coach@example.com')
            ->assertJsonPath('data.user.role', 'coach')
            ->assertJsonPath('data.user.school_id', $school->id)
            ->assertJsonPath('data.user.status', 'invited')
            ->assertJsonPath('data.accept_endpoint', '/api/v1/auth/accept-user-invite');

        $this->assertDatabaseHas('users', [
            'email' => 'new-coach@example.com',
            'school_id' => $school->id,
            'role' => 'coach',
            'active' => false,
        ]);
    }

    public function test_admin_lists_parents_with_real_links_and_invitation_history(): void
    {
        $school = School::factory()->create();
        $admin = $this->makeUser('admin', $school, 'admin@example.com');
        $parent = $this->makeUser('parent', $school, 'parent@example.com');

        $athleteUser = User::factory()->create([
            'name' => 'Ana Atleta',
            'email' => 'ana@example.com',
            'school_id' => $school->id,
            'role' => 'athlete',
            'active' => true,
        ]);
        $athleteUser->syncRoles(['athlete']);

        $athlete = Athlete::factory()->create([
            'user_id' => $athleteUser->id,
        ]);

        $athlete->parents()->attach($parent->id);

        $response = $this
            ->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/users?role=parent');

        $response->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.email', $parent->email)
            ->assertJsonPath('0.link_status', 'accepted')
            ->assertJsonPath('0.children.0.id', $athlete->id)
            ->assertJsonPath('0.children.0.name', 'Ana Atleta')
            ->assertJsonPath('0.children.0.link_status', 'accepted')
            ->assertJsonPath('0.invite_history.0.status', 'accepted')
            ->assertJsonPath('0.invite_history.0.athlete_id', $athlete->id);
    }

    public function test_admin_parent_deactivation_is_reflected_in_parent_history_contract(): void
    {
        $school = School::factory()->create();
        $admin = $this->makeUser('admin', $school, 'admin@example.com');
        $parent = $this->makeUser('parent', $school, 'parent@example.com');

        $athleteUser = User::factory()->create([
            'name' => 'Bruno Atleta',
            'email' => 'bruno@example.com',
            'school_id' => $school->id,
            'role' => 'athlete',
            'active' => true,
        ]);
        $athleteUser->syncRoles(['athlete']);

        $athlete = Athlete::factory()->create([
            'user_id' => $athleteUser->id,
        ]);

        $athlete->parents()->attach($parent->id);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/users/{$parent->id}", [
                'active' => false,
            ])
            ->assertOk();

        $response = $this
            ->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/users?role=parent');

        $response->assertOk()
            ->assertJsonPath('0.email', $parent->email)
            ->assertJsonPath('0.status', 'inactive')
            ->assertJsonPath('0.link_status', 'revoked')
            ->assertJsonPath('0.children.0.link_status', 'revoked')
            ->assertJsonPath('0.invite_history.0.status', 'revoked');

        $this->assertDatabaseHas('parent_invitation_histories', [
            'parent_id' => $parent->id,
            'athlete_id' => $athlete->id,
            'status' => 'revoked',
        ]);
    }

    public function test_invited_user_can_accept_invite_and_receive_auth_payload(): void
    {
        $school = School::factory()->create();
        $user = $this->makeUser('coach', $school, 'invited@example.com', [
            'name' => 'Convite Pendente',
            'active' => false,
            'invite_token' => 'INVITETOKEN1234567890ABCDEFGH1234',
            'invite_expires_at' => now()->addDays(7),
        ]);

        $response = $this->postJson('/api/v1/auth/accept-user-invite', [
            'token' => 'INVITETOKEN1234567890ABCDEFGH1234',
            'name' => 'Coach Aceito',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.email', $user->email)
            ->assertJsonPath('user.role', 'coach')
            ->assertJsonPath('user.school_id', $school->id)
            ->assertJsonPath('user.active', true);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Coach Aceito',
            'active' => true,
            'invite_token' => null,
        ]);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $school = School::factory()->create();
        $user = $this->makeUser('coach', $school, 'inactive@example.com', [
            'password' => bcrypt('password'),
            'active' => false,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertStatus(423)
            ->assertJson([
                'code' => 'AUTH_USER_INACTIVE',
            ]);
    }

    private function makeUser(string $role, School $school, string $email, array $overrides = []): User
    {
        $user = User::factory()->create(array_merge([
            'name' => ucfirst($role).' User',
            'email' => $email,
            'password' => Hash::make('password'),
            'school_id' => $school->id,
            'role' => $role,
            'active' => true,
        ], $overrides));

        $user->syncRoles([$role]);

        return $user;
    }
}
