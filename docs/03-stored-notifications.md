# Chapter 3: notifications that wait for the user

## What this chapter builds

- `App\Notifications\ShipmentStatusChanged`, a Laravel notification sent to the owner of a shipment when its status
  changes, on two channels:
  - `database`: a row in the `notifications` table (`make:notifications-table`), so a user who was offline finds it later;
  - `broadcast`: the same notification, with the same `id`, on `private-App.Models.User.{id}` for a user who is connected.
- Its type is `shipment.status-changed`, stored and broadcast alike, instead of the PHP class name.
- `ShipmentStatusUpdated` (chapter 2) now goes to the administrators only: the owner hears about the change once.
- `GET /notifications` (signed-in users): the unread notifications of the user, newest first.

## Where each thing lives

| What | Where |
|------|-------|
| Notifications, read or not | PostgreSQL, table `notifications` |
| The jobs that broadcast them | Redis (`QUEUE_CONNECTION=redis`), until the worker takes them |
| Live delivery | Reverb |

Redis does not keep a copy of the notifications: the table is the only record.

## Tests

`tests/Feature/ShipmentStatusNotificationTest.php`:

1. the owner is notified when the status of their shipment changes;
2. the notification is kept until the owner reads it;
3. an owner who is connected receives the same notification at once.

`tests/Feature/UnreadNotificationsTest.php`:

1. a user who comes back gets their notifications newest first;
2. a guest gets no notifications;
3. a notification already read is not delivered again.

`tests/Feature/ShipmentStatusBroadcastTest.php`: the announcement is broadcast to the administrators only.

## See it work

With Reverb and the worker running (restart the worker after pulling this chapter: `sail artisan queue:restart`),
and after `sail artisan migrate`:

```bash
./vendor/bin/sail node scripts/listen.mjs 5 private-App.Models.User.5
./vendor/bin/sail node scripts/listen.mjs 6 private-shipments
```

```text
User 5 is listening to private-App.Models.User.5. Waiting for events...
Illuminate\Notifications\Events\BroadcastNotificationCreated {"shipment_id":3,"tracking_number":"TRK-57450213","status":"in_transit","id":"ab6b6890-4236-4e1f-8a60-11e01bc63bc1","type":"shipment.status-changed"}

User 6 is listening to private-shipments. Waiting for events...
shipment.status-updated {"id":3,"tracking_number":"TRK-57450213","status":"in_transit"}
```

A notification broadcast by Laravel always arrives as the event `Illuminate\Notifications\Events\BroadcastNotificationCreated`;
the `type` field says which one it is.

Stop the owner's client, change the status again, and ask for what is pending (there is no login page yet, so
Tinker signs the user in):

```php
Illuminate\Support\Facades\Auth::setUser(App\Models\User::find(5));
app()->handle(Illuminate\Http\Request::create('/notifications', 'GET', server: ['HTTP_ACCEPT' => 'application/json']))->getContent();
```

## Next

Chapter 4: events, listeners and queues, so a status change does not wait for the notifications to be sent.
