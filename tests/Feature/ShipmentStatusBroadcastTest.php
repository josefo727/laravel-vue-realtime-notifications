<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Events\ShipmentStatusUpdated;
use App\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ShipmentStatusBroadcastTest extends TestCase
{
    use RefreshDatabase;

    public function test_changing_the_status_of_a_shipment_announces_it(): void
    {
        Event::fake([ShipmentStatusUpdated::class]);
        $shipment = Shipment::factory()->create(['status' => ShipmentStatus::Pending]);

        $shipment->update(['status' => ShipmentStatus::InTransit]);

        Event::assertDispatched(
            ShipmentStatusUpdated::class,
            fn (ShipmentStatusUpdated $event) => $event->shipment->is($shipment),
        );
    }
}
