<?php

namespace Tests\Unit;

use App\Models\App;
use App\SignatureValidator\SoketiSignatureValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Spatie\WebhookClient\WebhookConfig;
use Tests\TestCase;

class SoketiSignatureValidatorTest extends TestCase
{
    use RefreshDatabase;

    private SoketiSignatureValidator $validator;
    private WebhookConfig $config;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validator = new SoketiSignatureValidator();

        $this->config = new WebhookConfig([
            'name' => 'default',
            'signing_secret' => 'test-secret',
            'signature_header_name' => 'X-Pusher-Signature',
            'signature_validator' => SoketiSignatureValidator::class,
            'webhook_profile' => \Spatie\WebhookClient\WebhookProfile\ProcessEverythingWebhookProfile::class,
            'webhook_response' => \Spatie\WebhookClient\WebhookResponse\DefaultRespondsTo::class,
            'webhook_model' => \Spatie\WebhookClient\Models\WebhookCall::class,
            'process_webhook_job' => \App\Jobs\ProcessDebugWebhook::class,
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_returns_false_when_app_id_header_is_missing()
    {
        $request = Request::create('/webhooks', 'POST', [], [], [], [], 'test-payload');

        $this->assertFalse($this->validator->isValid($request, $this->config));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_returns_false_when_signature_header_is_missing()
    {
        $request = Request::create('/webhooks', 'POST', [], [], [], [], 'test-payload');
        $request->headers->set('x-app-id', '12345');

        $this->assertFalse($this->validator->isValid($request, $this->config));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_returns_false_when_app_does_not_exist()
    {
        $request = Request::create('/webhooks', 'POST', [], [], [], [], 'test-payload');
        $request->headers->set('x-app-id', '99999');
        $request->headers->set('X-Pusher-Signature', 'some-signature');

        $this->assertFalse($this->validator->isValid($request, $this->config));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_validates_correct_signature()
    {
        $app = App::create([
            'id' => '12345',
            'secret' => 'my-secret-key',
        ]);

        $payload = '{"events":[{"name":"test"}]}';
        $expectedSignature = hash_hmac('sha256', $payload, $app->secret);

        $request = Request::create('/webhooks', 'POST', [], [], [], [], $payload);
        $request->headers->set('x-app-id', (string) $app->id);
        $request->headers->set('X-Pusher-Signature', $expectedSignature);

        $this->assertTrue($this->validator->isValid($request, $this->config));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_rejects_invalid_signature()
    {
        $app = App::create([
            'id' => '12345',
            'secret' => 'my-secret-key',
        ]);

        $request = Request::create('/webhooks', 'POST', [], [], [], [], '{"events":[{"name":"test"}]}');
        $request->headers->set('x-app-id', $app->id);
        $request->headers->set('X-Pusher-Signature', 'invalid-signature');

        $this->assertFalse($this->validator->isValid($request, $this->config));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_bypasses_validation_when_disabled()
    {
        Config::set('webhook-client.disable_signature_validation', true);

        $request = Request::create('/webhooks', 'POST', [], [], [], [], 'test-payload');
        $request->headers->set('x-app-id', '12345');

        $this->assertTrue($this->validator->isValid($request, $this->config));
    }
}
