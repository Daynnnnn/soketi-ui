<?php

namespace Tests\Unit;

use App\Http\Controllers\WebhooksController;
use App\Models\App;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class WebhooksControllerTest extends TestCase
{
    use RefreshDatabase;

    private WebhooksController $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->controller = new WebhooksController();
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function toggleDebuggingWebhook_creates_webhook_when_none_exists()
    {
        $app = App::create([
            'id' => 'test-app',
            'secret' => 'secret',
        ]);

        $request = Request::create('/toggle-debug', 'POST');

        $this->controller->toggleDebuggingWebhook($request, $app);

        $app->refresh();

        $this->assertCount(1, $app->webhooks);
        $this->assertTrue($app->webhooks->first()['debug']);
        $this->assertEquals(url('/webhooks'), $app->webhooks->first()['url']);
        $this->assertEquals($app->id, $app->webhooks->first()['headers']['X-App-Id']);
        $this->assertEquals([
            'client_event',
            'channel_occupied',
            'channel_vacated',
            'member_added',
            'member_removed',
        ], $app->webhooks->first()['event_types']);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function toggleDebuggingWebhook_removes_webhook_when_one_exists()
    {
        $app = App::create([
            'id' => 'test-app',
            'secret' => 'secret',
            'webhooks' => collect([
                ['id' => 'debug-1', 'debug' => true, 'url' => 'http://example.com'],
                ['id' => 'regular-1', 'debug' => false, 'url' => 'http://example.com/webhook'],
            ]),
        ]);

        $request = Request::create('/toggle-debug', 'POST');

        $this->controller->toggleDebuggingWebhook($request, $app);

        $app->refresh();

        $this->assertCount(1, $app->webhooks);
        $this->assertIsList($app->webhooks->all());
        $this->assertFalse($app->webhooks->first()['debug']);
        $this->assertEquals('regular-1', $app->webhooks->first()['id']);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function save_creates_new_webhook()
    {
        $app = App::create([
            'id' => 'test-app',
            'secret' => 'secret',
        ]);

        $request = Request::create('/webhooks', 'POST', [
            'url' => 'https://example.com/webhook',
            'event_types' => ['client_event', 'channel_occupied'],
            'headers' => ['Authorization' => 'Bearer token'],
        ]);

        $this->controller->save($request, $app);

        $app->refresh();

        $this->assertCount(1, $app->webhooks);
        $this->assertEquals('https://example.com/webhook', $app->webhooks->first()['url']);
        $this->assertEquals(['client_event', 'channel_occupied'], $app->webhooks->first()['event_types']);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function save_updates_existing_webhook()
    {
        $webhookId = 'existing-webhook-id';
        $app = App::create([
            'id' => 'test-app',
            'secret' => 'secret',
            'webhooks' => collect([
                ['id' => $webhookId, 'url' => 'http://old-url.com', 'event_types' => ['old_event']],
            ]),
        ]);

        $request = Request::create('/webhooks', 'POST', [
            'id' => $webhookId,
            'url' => 'https://new-url.com/webhook',
            'event_types' => ['client_event'],
            'headers' => [],
        ]);

        $this->controller->save($request, $app);

        $app->refresh();

        $this->assertCount(1, $app->webhooks);
        $this->assertEquals('https://new-url.com/webhook', $app->webhooks->first()['url']);
        $this->assertEquals(['client_event'], $app->webhooks->first()['event_types']);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function delete_removes_webhook()
    {
        $webhookId = 'webhook-to-delete';
        $app = App::create([
            'id' => 'test-app',
            'secret' => 'secret',
            'webhooks' => collect([
                ['id' => $webhookId, 'url' => 'http://example.com'],
                ['id' => 'keep-this', 'url' => 'http://example.com/keep'],
            ]),
        ]);

        $request = Request::create('/webhooks', 'DELETE', [
            'id' => $webhookId,
        ]);

        $this->controller->delete($request, $app);

        $app->refresh();

        $this->assertCount(1, $app->webhooks);
        $this->assertEquals('keep-this', $app->webhooks->first()['id']);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function save_filters_empty_headers()
    {
        $app = App::create([
            'id' => 'test-app',
            'secret' => 'secret',
        ]);

        $request = Request::create('/webhooks', 'POST', [
            'url' => 'https://example.com/webhook',
            'event_types' => ['client_event'],
            'headers' => [
                'Authorization' => 'Bearer token',
                'Empty-Header' => '',
                '' => 'no-key',
            ],
        ]);

        $this->controller->save($request, $app);

        $app->refresh();

        $headers = $app->webhooks->first()['headers'];
        $this->assertArrayHasKey('Authorization', $headers);
        $this->assertArrayNotHasKey('Empty-Header', $headers);
        $this->assertArrayNotHasKey('', $headers);
    }
}
