<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentChannelAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['broadcasting.default' => 'reverb']);
        require base_path('routes/channels.php');
    }

    public function test_a_user_may_listen_to_their_own_private_channel(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => "private-App.Models.User.{$user->id}",
        ]);

        $response->assertOk();
        $response->assertJsonStructure(['auth']);
    }

    public function test_a_user_may_not_listen_to_the_private_channel_of_another_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $response = $this->actingAs($user)->post('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => "private-App.Models.User.{$otherUser->id}",
        ]);

        $response->assertForbidden();
    }

    public function test_a_guest_may_not_listen_to_any_private_channel(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => "private-App.Models.User.{$user->id}",
        ]);

        $response->assertForbidden();
    }

    public function test_an_administrator_may_listen_to_the_shipments_channel(): void
    {
        $administrator = User::factory()->administrator()->create();

        $response = $this->actingAs($administrator)->post('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-shipments',
        ]);

        $response->assertOk();
        $response->assertJsonStructure(['auth']);
    }

    public function test_a_user_who_is_not_an_administrator_may_not_listen_to_the_shipments_channel(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-shipments',
        ]);

        $response->assertForbidden();
    }
}
