# Chapter 4: events, listeners and queues

## What this chapter builds

- `App\Listeners\NotifyShipmentOwner` listens to `ShipmentStatusUpdated` and notifies the owner. The model only
  announces the change; it no longer knows who is told about it. Laravel finds the listener on its own (the type of
  the `handle()` argument); `sail artisan event:list` shows it.
- `ShipmentStatusChanged` implements `ShouldQueue`: changing a status writes the shipment and queues the work.
  The notification row and its broadcast are written by the worker.
- The notification and the announcement keep the status of **their** change. A queued job stores the model's id
  and reads the model again when it runs, so without this two quick changes would both say the last status.
- `ShipmentStatusUpdated` implements `ShouldDispatchAfterCommit`: a status change inside a database transaction is
  announced (and its owner notified) only once the transaction commits. If it rolls back, nothing reaches the queue.
- Supervisor runs the queue worker and Reverb inside the Sail container, and starts them again when they stop.

## The trap: a queued job reads the model when it runs, not when it was queued

`SerializesModels` keeps only the class and the id of a model. The worker loads the row again, as it is at that
moment. Anything that must describe the past (here, the status of one change) is copied into the job when it is
created:

```php
public ShipmentStatus $status;

public function __construct(public Shipment $shipment)
{
    $this->status = $shipment->status;
}
```

The tests reproduce what the queue does with `unserialize(serialize($notification))`.

## Supervisor

Sail already runs `supervisord` in the container (for `artisan serve`). `compose.yaml` mounts
[docker/supervisord.conf](../docker/supervisord.conf) over its configuration, which adds two programs:

- `queue`: `artisan queue:work --tries=3`, `autorestart=true`, `stopwaitsecs=60`;
- `reverb`: `artisan reverb:start --debug`, `autorestart=true`.

`autorestart=true` matters: `queue:restart` makes the worker finish its job and exit with status 0. With
Supervisor's default (`unexpected`), an exit with status 0 is expected and the worker would stay stopped.

```bash
./vendor/bin/sail exec laravel.test supervisorctl status
./vendor/bin/sail exec laravel.test supervisorctl stop queue
./vendor/bin/sail exec laravel.test supervisorctl start queue
./vendor/bin/sail logs -f laravel.test
```

A job that fails three times goes to the `failed_jobs` table: `./vendor/bin/sail artisan queue:failed`,
`./vendor/bin/sail artisan queue:retry all`.

Known limit: if a shipment is deleted before the worker runs, the queued notification cannot load it, fails three
times and lands in `failed_jobs` (`SendQueuedNotifications` does not delete jobs whose models are missing; broadcast
events do). `#[DeleteWhenMissingModels]` on the notification changes that when the app can delete shipments.

## Tests

`tests/Feature/ShipmentStatusNotificationTest.php`, new in this chapter:

1. whoever announces a status change also notifies the owner;
2. the status change does not wait for the notification to be sent;
3. the notification tells the status of its change, even if the shipment moved on.

`tests/Feature/ShipmentStatusBroadcastTest.php`:

1. the announcement tells the status of its change, even if the shipment moved on;
2. a status change that is rolled back sends nothing to the queue.

Inside a test, `RefreshDatabase` wraps everything in a transaction that never commits. Laravel's testing transactions
manager counts that outer transaction as committed, so after-commit work still runs in the other tests.

## See it work

With the worker stopped (`supervisorctl stop queue`), change one shipment twice:

```php
$shipment = App\Models\Shipment::find(5);
$shipment->update(['status' => App\Enums\ShipmentStatus::InTransit]);
$shipment->update(['status' => App\Enums\ShipmentStatus::Delivered]);
```

`sail artisan queue:monitor redis:default` shows six pending jobs: per change, one broadcast of the announcement and
one job per notification channel (`database`, `broadcast`). Start the worker and the owner receives both, in order:

```text
Illuminate\Notifications\Events\BroadcastNotificationCreated {"shipment_id":5,"tracking_number":"TRK-54505213","status":"in_transit",...}
Illuminate\Notifications\Events\BroadcastNotificationCreated {"shipment_id":5,"tracking_number":"TRK-54505213","status":"delivered",...}
```

## Next

Chapter 5: the browser. A minimal sign-in (the private channels and `GET /notifications` need a real session), then
Echo and Vue receive the notifications, tested with Vitest. Marking notifications as read comes with the interface
in chapter 6.
