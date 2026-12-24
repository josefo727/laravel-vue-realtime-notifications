<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Events\ShipmentStatusUpdated;
use App\Models\Shipment;
use App\Notifications\ShipmentStatusChanged;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Events\BroadcastNotificationCreated;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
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

    public function test_the_notification_is_kept_until_the_owner_reads_it(): void
    {
        $shipment = Shipment::factory()->create([
            'tracking_number' => 'TRK-12345678',
            'status' => ShipmentStatus::Pending,
        ]);

        $shipment->update(['status' => ShipmentStatus::InTransit]);

        $notification = $shipment->user->unreadNotifications()->sole();
        $this->assertSame('shipment.status-changed', $notification->type);
        $this->assertSame([
            'shipment_id' => $shipment->id,
            'tracking_number' => 'TRK-12345678',
            'status' => 'in_transit',
        ], $notification->data);
    }

    public function test_an_owner_who_is_connected_receives_the_same_notification_at_once(): void
    {
        Event::fake([BroadcastNotificationCreated::class]);
        $shipment = Shipment::factory()->create(['status' => ShipmentStatus::Pending]);

        $shipment->update(['status' => ShipmentStatus::InTransit]);

        $stored = $shipment->user->notifications()->sole();
        Event::assertDispatched(
            BroadcastNotificationCreated::class,
            function (BroadcastNotificationCreated $event) use ($shipment, $stored) {
                $this->assertEquals(
                    [new PrivateChannel("App.Models.User.{$shipment->user_id}")],
                    $event->broadcastOn(),
                );
                $this->assertSame([
                    'shipment_id' => $shipment->id,
                    'tracking_number' => $shipment->tracking_number,
                    'status' => 'in_transit',
                    'id' => $stored->id,
                    'type' => 'shipment.status-changed',
                ], $event->broadcastWith());

                return true;
            },
        );
    }

    public function test_whoever_announces_a_status_change_also_notifies_the_owner(): void
    {
        Notification::fake();
        $shipment = Shipment::factory()->create();

        ShipmentStatusUpdated::dispatch($shipment);

        Notification::assertSentTo($shipment->user, ShipmentStatusChanged::class);
    }

    public function test_the_status_change_does_not_wait_for_the_notification_to_be_sent(): void
    {
        Queue::fake();
        $shipment = Shipment::factory()->create(['status' => ShipmentStatus::Pending]);

        $shipment->update(['status' => ShipmentStatus::InTransit]);

        Queue::assertPushed(
            SendQueuedNotifications::class,
            fn (SendQueuedNotifications $job) => $job->notification instanceof ShipmentStatusChanged,
        );
        $this->assertSame(0, $shipment->user->notifications()->count());
    }

    public function test_the_notification_tells_the_status_of_its_change_even_if_the_shipment_moved_on(): void
    {
        $shipment = Shipment::factory()->create(['status' => ShipmentStatus::InTransit]);
        $notification = new ShipmentStatusChanged($shipment);
        $shipment->updateQuietly(['status' => ShipmentStatus::Delivered]);

        $queued = unserialize(serialize($notification));

        $this->assertSame('in_transit', $queued->toArray($shipment->user)['status']);
    }
}
