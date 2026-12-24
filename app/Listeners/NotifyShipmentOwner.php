<?php

namespace App\Listeners;

use App\Events\ShipmentStatusUpdated;
use App\Notifications\ShipmentStatusChanged;

class NotifyShipmentOwner
{
    public function handle(ShipmentStatusUpdated $event): void
    {
        $event->shipment->user->notify(new ShipmentStatusChanged($event->shipment));
    }
}
