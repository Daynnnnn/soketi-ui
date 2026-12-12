<?php

namespace Tests\Unit;

use App\Jobs\ProcessDebugWebhook;
use App\Models\App;
use App\Notifications\NewDebugEvents;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Spatie\WebhookClient\Models\WebhookCall;
use Tests\TestCase;

class ProcessDebugWebhookTest extends TestCase
{
    use RefreshDatabase;

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_dispatches_new_debug_events_broadcast()
    {
        Event::fake([NewDebugEvents::class]);

        $app = App::create([
            'id' => 'test-app-id',
            'secret' => 'test-secret',
        ]);

        $webhookCall = WebhookCall::create([
            'name' => 'default',
            'url' => 'http://test.com/webhook',
            'payload' => [
                'time_ms' => 1700000000000,
                'events' => [
                    ['name' => 'client_event', 'channel' => 'test-channel'],
                    ['name' => 'channel_occupied', 'channel' => 'presence-test'],
                ],
            ],
            'headers' => ['X-App-Id' => ['test-app-id']],
        ]);

        $job = new ProcessDebugWebhook($webhookCall);
        $job->handle();

        Event::assertDispatched(NewDebugEvents::class, function ($event) use ($app) {
            $broadcastOn = $event->broadcastOn();
            $broadcastWith = $event->broadcastWith();

            return $broadcastOn->name === 'events_' . $app->id
                && count($broadcastWith) === 2
                && isset($broadcastWith[0]['pusher_created_at'])
                && isset($broadcastWith[0]['debug_uuid']);
        });
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_adds_timestamp_and_uuid_to_events()
    {
        Event::fake([NewDebugEvents::class]);

        App::create([
            'id' => 'test-app-id',
            'secret' => 'test-secret',
        ]);

        $webhookCall = WebhookCall::create([
            'name' => 'default',
            'url' => 'http://test.com/webhook',
            'payload' => [
                'time_ms' => 1700000000000,
                'events' => [
                    ['name' => 'client_event', 'channel' => 'test-channel'],
                ],
            ],
            'headers' => ['X-App-Id' => ['test-app-id']],
        ]);

        $job = new ProcessDebugWebhook($webhookCall);
        $job->handle();

        Event::assertDispatched(NewDebugEvents::class, function ($event) {
            $events = $event->broadcastWith();

            return isset($events[0]['pusher_created_at'])
                && isset($events[0]['debug_uuid'])
                && $events[0]['name'] === 'client_event'
                && $events[0]['channel'] === 'test-channel';
        });
    }
}
