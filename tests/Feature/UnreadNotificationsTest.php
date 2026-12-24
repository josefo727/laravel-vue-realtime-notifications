<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnreadNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_who_comes_back_gets_their_notifications_newest_first(): void
    {
        $owner = User::factory()->create();
        [$first, $second] = Shipment::factory()->for($owner)->count(2)->create();
        $first->update(['status' => ShipmentStatus::InTransit]);
        $this->travel(1)->minute();
        $second->update(['status' => ShipmentStatus::Delivered]);
        Shipment::factory()->create()->update(['status' => ShipmentStatus::InTransit]);
        [$newer, $older] = $owner->notifications;

        $response = $this->actingAs($owner)->getJson('/notifications');

        $response->assertOk();
        $response->assertExactJson([
            [
                'id' => $newer->id,
                'type' => 'shipment.status-changed',
                'data' => [
                    'shipment_id' => $second->id,
                    'tracking_number' => $second->tracking_number,
                    'status' => 'delivered',
                ],
                'created_at' => $newer->created_at->toJSON(),
            ],
            [
                'id' => $older->id,
                'type' => 'shipment.status-changed',
                'data' => [
                    'shipment_id' => $first->id,
                    'tracking_number' => $first->tracking_number,
                    'status' => 'in_transit',
                ],
                'created_at' => $older->created_at->toJSON(),
            ],
        ]);
    }

    public function test_a_guest_gets_no_notifications(): void
    {
        $response = $this->getJson('/notifications');

        $response->assertUnauthorized();
    }

    public function test_a_notification_already_read_is_not_delivered_again(): void
    {
        $shipment = Shipment::factory()->create();
        $shipment->update(['status' => ShipmentStatus::InTransit]);
        $shipment->user->notifications()->sole()->markAsRead();

        $response = $this->actingAs($shipment->user)->getJson('/notifications');

        $response->assertOk();
        $response->assertExactJson([]);
    }
}
