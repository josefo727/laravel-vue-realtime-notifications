<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Notifications\ShipmentStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ShipmentStatusNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_owner_is_notified_when_the_status_of_their_shipment_changes(): void
    {
        Notification::fake();
        $shipment = Shipment::factory()->create(['status' => ShipmentStatus::Pending]);

        $shipment->update(['status' => ShipmentStatus::InTransit]);

        Notification::assertSentTo(
            $shipment->user,
            ShipmentStatusChanged::class,
            fn (ShipmentStatusChanged $notification) => $notification->shipment->is($shipment),
        );
    }
}
