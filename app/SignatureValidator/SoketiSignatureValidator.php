<?php

namespace App\SignatureValidator;

use App\Models\App;
use Illuminate\Http\Request;
use Spatie\WebhookClient\SignatureValidator\SignatureValidator;
use Spatie\WebhookClient\WebhookConfig;

class SoketiSignatureValidator implements SignatureValidator
{
    public function isValid(Request $request, WebhookConfig $config): bool
    {
        if (config('webhook-client.disable_signature_validation', false)) {
            return true;
        }

        $appId = $request->header('x-app-id');

        if ($appId == null) {
            return false;
        }

        $signature = $request->header($config->signatureHeaderName);

        if (! $signature) {
            return false;
        }

        $app = App::firstWhere('id', $appId);

        if (! $app || blank($app->secret)) {
            return false;
        }

        $computedSignature = hash_hmac('sha256', $request->getContent(), $app->secret);

        return hash_equals($signature, $computedSignature);
    }
}
