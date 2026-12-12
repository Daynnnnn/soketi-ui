<?php

namespace Tests\Feature;

use App\Models\App;
use App\Models\User;
use App\Notifications\NewDebugEvents;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class SoketiUpgradeTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_soketi_credentials_survive_migration_and_rollback(): void
    {
        $app = App::factory()->create(['key' => 'existing-key']);
        $migration = require database_path('migrations/2023_12_29_132825_create_apps_table.php');

        $migration->up();
        $migration->down();

        $this->assertDatabaseHas('apps', $app->only('id', 'key', 'secret'));
    }

    public function test_an_authenticated_user_can_create_and_manage_an_app_on_a_new_database(): void
    {
        $this->actingAs(User::factory()->create())
            ->from('/apps')
            ->withHeader('X-Inertia', 'true')
            ->post('/apps/create', ['name' => 'Test app'])
            ->assertRedirect('/apps');

        $app = App::sole();
        $this->assertNotEmpty($app->key);
        $this->assertNotEmpty($app->secret);
        foreach (['max_connections', 'max_backend_events_per_sec', 'max_client_events_per_sec', 'max_read_req_per_sec'] as $limit) {
            $this->assertSame(-1, $app->$limit, $limit);
        }

        foreach ([
            'max_presence_members_per_channel',
            'max_presence_member_size_in_kb',
            'max_channel_name_length',
            'max_event_channels_at_once',
            'max_event_name_length',
            'max_event_payload_in_kb',
            'max_event_batch_size',
        ] as $limit) {
            $this->assertArrayHasKey($limit, $app->getAttributes());
            $this->assertNull($app->$limit, $limit);
        }

        $this->post("/apps/{$app->id}/limits", ['max_event_batch_size' => 20])
            ->assertRedirect('/apps');

        $this->withoutHeader('X-Inertia')->get('/apps')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Apps')
                ->where('apps.0.name', 'Test app')
                ->where('apps.0.max_event_batch_size', 20)
                ->missing('auth.user.password'));
    }

    public function test_limits_can_use_server_defaults_and_only_rates_and_connections_allow_minus_one(): void
    {
        $app = App::factory()->create(['max_channel_name_length' => 100]);
        $url = "/apps/{$app->id}/limits";

        $this->actingAs(User::factory()->create())
            ->post($url, ['max_channel_name_length' => -1, 'max_connections' => -2])
            ->assertSessionHasErrors(['max_channel_name_length', 'max_connections']);
        $this->assertSame(100, $app->fresh()->max_channel_name_length);

        $this->post($url, [
            'max_connections' => -1,
            'max_backend_events_per_sec' => 0,
            'max_channel_name_length' => '',
        ])->assertSessionHasNoErrors();

        $app->refresh();
        $this->assertSame(-1, $app->max_connections);
        $this->assertSame(0, $app->max_backend_events_per_sec);
        $this->assertNull($app->max_channel_name_length);
    }

    public function test_only_signed_webhooks_are_processed_without_a_browser_session(): void
    {
        Event::fake([NewDebugEvents::class]);
        $app = App::factory()->create();
        $payload = ['time_ms' => 1700000000000, 'events' => [['name' => 'client_event']]];
        $headers = ['X-App-Id' => $app->id];

        $this->postJson('/webhooks', $payload, $headers)->assertForbidden();
        $this->assertDatabaseCount('webhook_calls', 0);

        $headers['X-Pusher-Signature'] = hash_hmac('sha256', json_encode($payload), $app->secret);
        $this->postJson('/webhooks', $payload, $headers)->assertOk();
        $this->assertDatabaseCount('webhook_calls', 1);
        Event::assertDispatched(NewDebugEvents::class, fn ($event) => $event->broadcastOn()->name === 'events_'.$app->id);
    }
}
