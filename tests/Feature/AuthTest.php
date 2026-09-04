<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_login_with_valid_credentials_returns_token(): void
    {
        $user = User::factory()->create(['password' => bcrypt('password')]);
        $user->assignRole('athlete');

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'token',
                'token_type',
                'user' => ['id', 'name', 'email', 'role', 'permissions'],
            ])
            ->assertJson([
                'token_type' => 'Bearer',
                'user' => [
                    'id' => $user->id,
                    'email' => $user->email,
                    'role' => 'athlete',
                ],
            ]);
    }

    public function test_login_with_invalid_credentials_returns_401(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'invalid@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'code' => 'AUTH_INVALID_CREDENTIALS',
            ]);
    }

    public function test_me_without_token_returns_401(): void
    {
        $response = $this->getJson('/api/v1/auth/me');

        $response->assertUnauthorized();
    }

    public function test_me_with_valid_token_returns_user(): void
    {
        $user = User::factory()->create();
        $user->assignRole('athlete');

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/auth/me');

        $response->assertOk()
            ->assertJson([
                'user' => [
                    'id' => $user->id,
                    'email' => $user->email,
                    'role' => 'athlete',
                ],
            ]);
    }

    public function test_refresh_rotates_token_and_returns_auth_payload(): void
    {
        $user = User::factory()->create();
        $user->assignRole('athlete');

        $plainTextToken = $user->createToken('api-token')->plainTextToken;

        $response = $this
            ->withHeader('Authorization', 'Bearer '.$plainTextToken)
            ->postJson('/api/v1/auth/refresh');

        $response->assertOk()
            ->assertJsonStructure([
                'token',
                'token_type',
                'user' => ['id', 'name', 'email', 'role', 'permissions'],
            ])
            ->assertJson([
                'user' => [
                    'id' => $user->id,
                    'role' => 'athlete',
                ],
            ]);

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_auth_payload_uses_canonical_role_priority_from_spatie_roles(): void
    {
        $user = User::factory()->create(['role' => 'athlete']);
        $user->assignRole('athlete');
        $user->assignRole('admin');

        $response = $this
            ->actingAs($user, 'sanctum')
            ->getJson('/api/v1/auth/me');

        $response->assertOk()
            ->assertJson([
                'user' => [
                    'id' => $user->id,
                    'role' => 'admin',
                ],
            ]);
    }

    public function test_google_login_returns_api_session_with_canonical_role(): void
    {
        config()->set('services.google.client_id', 'google-client-id');

        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'google-client-id',
                'email' => 'google.user@example.com',
                'email_verified' => true,
                'name' => 'Google User',
                'sub' => 'google-sub-123',
            ]),
        ]);

        $user = User::factory()->create([
            'email' => 'google.user@example.com',
        ]);
        $user->assignRole('coach');

        $response = $this->postJson('/api/v1/auth/google', [
            'id_token' => 'google-id-token',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'token',
                'token_type',
                'user' => ['id', 'name', 'email', 'role', 'permissions'],
            ])
            ->assertJson([
                'user' => [
                    'id' => $user->id,
                    'email' => 'google.user@example.com',
                    'role' => 'coach',
                ],
            ]);
    }

    public function test_logout_revokes_current_token(): void
    {
        $user = User::factory()->create();
        $user->assignRole('athlete');

        $plainTextToken = $user->createToken('api-token')->plainTextToken;

        $response = $this
            ->withHeader('Authorization', 'Bearer '.$plainTextToken)
            ->postJson('/api/v1/auth/logout');

        $response->assertOk()
            ->assertJson(['message' => 'Logged out successfully']);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
