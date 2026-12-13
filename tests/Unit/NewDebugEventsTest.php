<?php

namespace Tests\Unit;

use App\Notifications\NewDebugEvents;
use Illuminate\Support\Collection;
use Tests\TestCase;

class NewDebugEventsTest extends TestCase
{
    #[\PHPUnit\Framework\Attributes\Test]
    public function it_broadcasts_on_correct_channel()
    {
        $events = collect([
            ['name' => 'client_event', 'channel' => 'test-channel'],
        ]);

        $notification = new NewDebugEvents($events, 'app-123');

        $channel = $notification->broadcastOn();

        $this->assertEquals('events_app-123', $channel->name);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_broadcasts_events_as_array()
    {
        $events = collect([
            ['name' => 'client_event', 'channel' => 'test-channel', 'data' => ['foo' => 'bar']],
            ['name' => 'channel_occupied', 'channel' => 'presence-test'],
        ]);

        $notification = new NewDebugEvents($events, 'app-123');

        $broadcastData = $notification->broadcastWith();

        $this->assertIsArray($broadcastData);
        $this->assertCount(2, $broadcastData);
        $this->assertEquals('client_event', $broadcastData[0]['name']);
        $this->assertEquals('channel_occupied', $broadcastData[1]['name']);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_handles_empty_events_collection()
    {
        $events = collect([]);

        $notification = new NewDebugEvents($events, 'app-123');

        $broadcastData = $notification->broadcastWith();

        $this->assertIsArray($broadcastData);
        $this->assertEmpty($broadcastData);
    }
}
