# Chapter 1: environment and the first tested behaviour

## What this chapter builds

- A Laravel 13 project on Sail with PostgreSQL and Redis. Tests run on PostgreSQL (database `testing`), not SQLite.
- Broadcasting with Laravel Reverb (`install:broadcasting --reverb`), port 8080 published from the Sail container.
- Queue and cache on Redis: broadcast events are queued and a worker sends them to Reverb.
- A `Shipment` that belongs to a user and has a `ShipmentStatus` (`pending`, `in_transit`, `delivered`).
- When, and only when, the status of a shipment changes, `ShipmentStatusUpdated` is broadcast on the owner's
  private channel `App.Models.User.{id}` as `shipment.status-updated`, with `id`, `tracking_number` and `status`.

## Tests

`tests/Feature/ShipmentStatusBroadcastTest.php`:

1. changing the status of a shipment announces it;
2. other changes to a shipment announce nothing;
3. the announcement is broadcast on the private channel of the owner;
4. the announcement carries the shipment and its new status.

## Try it by hand

With Reverb and the queue worker running:

```bash
./vendor/bin/sail artisan tinker
```

```php
$shipment = App\Models\Shipment::factory()->create();
$shipment->update(['status' => App\Enums\ShipmentStatus::InTransit]);
```

The worker shows `App\Events\ShipmentStatusUpdated ... DONE`: Reverb accepted the message. Nobody listens yet;
authorising the private channel is chapter 2.

## Next

Chapter 2: who may listen. Channel authorisation for the owner and an administrators' channel.
