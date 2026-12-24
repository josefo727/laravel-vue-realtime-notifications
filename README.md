# Laravel + Vue: real-time notifications with Reverb, test first

The code of a series of articles on [jose-gutierrez.com](https://jose-gutierrez.com): a shipment tracking app that
notifies its users in real time, built with Laravel, Reverb and Vue, one test at a time.

Each chapter is a branch that starts where the previous one ends, and a tag marks the code of each chapter.

| Chapter | Branch | Notes |
|---------|--------|-------|
| 1. Environment and the first tested behaviour | `ch-01-environment` | [docs/01-environment.md](docs/01-environment.md) |
| 2. Channels and authorisation | `ch-02-channels` | [docs/02-channels.md](docs/02-channels.md) |
| 3. Notifications that wait for the user | `ch-03-stored-notifications` | [docs/03-stored-notifications.md](docs/03-stored-notifications.md) |
| 4. Events, listeners and queues | `ch-04-queues` | [docs/04-queues.md](docs/04-queues.md) |

## Stack

Laravel 13 (PHP 8.6 in the Sail container), PostgreSQL 18, Redis, Laravel Reverb 1.15. Tests run on PostgreSQL,
the same engine the app uses.

## Run it

Requirements: Docker, and PHP 8.3+ with Composer on the host for the first install.

```bash
git clone <this repository> && cd laravel-vue-realtime-notifications
git switch ch-04-queues
composer install
cp .env.example .env
php artisan key:generate
./vendor/bin/sail up -d
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan test
```

From chapter 4 on, `sail up -d` also starts Reverb and the queue worker, under Supervisor
([docker/supervisord.conf](docker/supervisord.conf)). Their output goes to `./vendor/bin/sail logs -f laravel.test`.
After changing code, restart the worker: `./vendor/bin/sail artisan queue:restart`. (Chapters 1 to 3 start them by
hand: `sail artisan reverb:start --debug` and `sail artisan queue:work`, each in its own terminal.)

## License

MIT.
