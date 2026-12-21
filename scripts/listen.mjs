// A tiny Reverb client to check that a channel works, without a browser.
//
// Run it inside Sail, while Reverb and the queue worker are running:
//   ./vendor/bin/sail node scripts/listen.mjs <userId> <channel>
// Example:
//   ./vendor/bin/sail node scripts/listen.mjs 1 private-App.Models.User.1
//
// It connects to Reverb, asks the application to authorise the channel for that user
// (the same rules as POST /broadcasting/auth, from routes/channels.php), subscribes and
// prints every event it receives. Stop it with Ctrl+C.
import { execFileSync } from 'node:child_process';

const [userId, channel] = process.argv.slice(2);

if (! userId || ! channel) {
    console.error('Usage: node scripts/listen.mjs <userId> <channel>');
    process.exit(1);
}

function artisanTinker(code) {
    const output = execFileSync('php', ['artisan', 'tinker', '--execute', code]).toString().trim();

    return JSON.parse(output.split('\n').pop());
}

function authorise(socketId) {
    return artisanTinker(`
        $request = Illuminate\\Http\\Request::create('/broadcasting/auth', 'POST', [
            'socket_id' => '${socketId}',
            'channel_name' => '${channel}',
        ]);
        $request->setUserResolver(fn () => App\\Models\\User::find(${Number(userId)}));
        try {
            echo json_encode(Illuminate\\Support\\Facades\\Broadcast::auth($request));
        } catch (Symfony\\Component\\HttpKernel\\Exception\\AccessDeniedHttpException $exception) {
            echo json_encode(['denied' => true]);
        }
    `);
}

const { key, port } = artisanTinker(
    "echo json_encode(['key' => config('reverb.apps.apps.0.key'), 'port' => config('reverb.servers.reverb.port')]);",
);
const socket = new WebSocket(`ws://localhost:${port}/app/${key}?protocol=7`);

socket.onmessage = (message) => {
    const { event, data } = JSON.parse(message.data);

    if (event === 'pusher:connection_established') {
        const { auth } = authorise(JSON.parse(data).socket_id);

        if (! auth) {
            console.log(`User ${userId} may not listen to ${channel}.`);
            socket.close();

            return;
        }

        socket.send(JSON.stringify({ event: 'pusher:subscribe', data: { auth, channel } }));

        return;
    }

    if (event === 'pusher:ping') {
        socket.send(JSON.stringify({ event: 'pusher:pong', data: {} }));

        return;
    }

    if (event === 'pusher_internal:subscription_succeeded') {
        console.log(`User ${userId} is listening to ${channel}. Waiting for events...`);

        return;
    }

    console.log(event, data);
};

socket.onclose = () => process.exit(0);
