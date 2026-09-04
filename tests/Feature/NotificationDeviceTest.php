<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationDeviceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_authenticated_user_can_register_push_device_and_receive_contract(): void
    {
        $user = User::factory()->create();
        $user->assignRole('athlete');

        $response = $this->actingAs($user, 'sanctum')->putJson('/api/v1/notifications/device', [
            'fcm_token' => str_repeat('a', 32),
            'device_uuid' => 'ios-simulator-001',
            'platform' => 'ios',
            'app_version' => '1.0.0',
        ]);

        $response->assertOk()
            ->assertJsonPath('device.device_uuid', 'ios-simulator-001')
            ->assertJsonPath('device.platform', 'ios')
            ->assertJsonPath('push_contract.provider', 'fcm');

        $this->assertDatabaseHas('notification_devices', [
            'user_id' => $user->id,
            'device_uuid' => 'ios-simulator-001',
            'platform' => 'ios',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'fcm_token' => str_repeat('a', 32),
        ]);
    }
}
