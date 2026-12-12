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

    public function test_only_signed_webhooks_are_processed_without_a_browser_session(): void
    {
        Event::fake([NewDebugEvents::class]);
        $app = App::factory()->create();
        $payload = ['time_ms' => 1700000000000, 'events' => [['name' => 'client_event']]];
        $headers = ['X-App-Id' => $app->id];

        $this->postJson('/webhooks', $payload, $headers)->assertForbidden();
        $this->assertDatabaseCount('webhook_calls', 0);

        $headers['Signature'] = hash_hmac('sha256', json_encode($payload), $app->secret);
        $this->postJson('/webhooks', $payload, $headers)->assertOk();
        $this->assertDatabaseCount('webhook_calls', 1);
        Event::assertDispatched(NewDebugEvents::class, fn ($event) => $event->broadcastOn()->name === 'events_'.$app->id);
    }
}
