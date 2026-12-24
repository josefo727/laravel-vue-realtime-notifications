<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Events\ShipmentStatusUpdated;
use App\Models\Shipment;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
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

    public function test_other_changes_to_a_shipment_announce_nothing(): void
    {
        Event::fake([ShipmentStatusUpdated::class]);
        $shipment = Shipment::factory()->create();

        $shipment->update(['tracking_number' => 'TRK-00000001']);

        Event::assertNotDispatched(ShipmentStatusUpdated::class);
    }

    public function test_the_announcement_is_broadcast_to_the_administrators_only(): void
    {
        $shipment = Shipment::factory()->create();

        $event = new ShipmentStatusUpdated($shipment);

        $this->assertInstanceOf(ShouldBroadcast::class, $event);
        $this->assertEquals([new PrivateChannel('shipments')], $event->broadcastOn());
    }

    public function test_the_announcement_carries_the_shipment_and_its_new_status(): void
    {
        $shipment = Shipment::factory()->create([
            'tracking_number' => 'TRK-12345678',
            'status' => ShipmentStatus::InTransit,
        ]);

        $event = new ShipmentStatusUpdated($shipment);

        $this->assertSame('shipment.status-updated', $event->broadcastAs());
        $this->assertSame([
            'id' => $shipment->id,
            'tracking_number' => 'TRK-12345678',
            'status' => 'in_transit',
        ], $event->broadcastWith());
    }

    public function test_the_announcement_tells_the_status_of_its_change_even_if_the_shipment_moved_on(): void
    {
        $shipment = Shipment::factory()->create(['status' => ShipmentStatus::InTransit]);
        $event = new ShipmentStatusUpdated($shipment);
        $shipment->updateQuietly(['status' => ShipmentStatus::Delivered]);

        $queued = unserialize(serialize($event));

        $this->assertSame('in_transit', $queued->broadcastWith()['status']);
    }

    public function test_a_status_change_that_is_rolled_back_sends_nothing_to_the_queue(): void
    {
        Queue::fake();
        $shipment = Shipment::factory()->create(['status' => ShipmentStatus::Pending]);

        try {
            DB::transaction(function () use ($shipment): void {
                $shipment->update(['status' => ShipmentStatus::InTransit]);

                throw new RuntimeException('Something failed after the change.');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame(ShipmentStatus::Pending, $shipment->fresh()->status);
        Queue::assertNothingPushed();
    }
}
