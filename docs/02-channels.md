# Chapter 2: channels and authorisation

## What this chapter builds

- Two private channels in `routes/channels.php`:
  - `App.Models.User.{id}`: only that user (written by `install:broadcasting`);
  - `shipments`: only administrators (`users.is_admin`, not mass assignable).
- `ShipmentStatusUpdated` is broadcast on both: the owner and the administrators hear every status change.
- Tests for `POST /broadcasting/auth` that run with the Reverb broadcaster.

## The trap: the null broadcaster authorises everything

`phpunit.xml` sets `BROADCAST_CONNECTION=null`. `NullBroadcaster::auth()` does nothing, so `/broadcasting/auth`
answers 200 to every user for every channel and never runs `routes/channels.php`. A test that only checks the
status code passes either way. `ShipmentChannelAuthorizationTest` switches to Reverb and reloads the channels:

```php
protected function setUp(): void
{
    parent::setUp();

    config(['broadcasting.default' => 'reverb']);
    require base_path('routes/channels.php');
}
```

Signing a channel is an HMAC with `REVERB_APP_SECRET`: these tests do not need a running Reverb server.

## Tests

`tests/Feature/ShipmentChannelAuthorizationTest.php`:

1. a user may listen to their own private channel;
2. a user may not listen to the private channel of another user;
3. a guest may not listen to any private channel;
4. an administrator may listen to the shipments channel;
5. a user who is not an administrator may not listen to the shipments channel.

`tests/Feature/ShipmentStatusBroadcastTest.php`: the announcement is broadcast to the owner and to the administrators.

## After changing code

A running `queue:work` keeps the old code in memory. Restart it:

```bash
./vendor/bin/sail artisan queue:restart
```

## Next

Chapter 3: storing the notifications, so a user who was offline still sees them.
