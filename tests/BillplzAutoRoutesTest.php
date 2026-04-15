<?php

declare(strict_types=1);

namespace Billplz\Laravel\Tests;

use Billplz\Laravel\BillplzServiceProvider;
use Billplz\Laravel\Events\BillplzWebhookReceived;
use Illuminate\Support\Facades\Event;
use Orchestra\Testbench\TestCase;

final class BillplzAutoRoutesTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [BillplzServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        tap($app['config'], function ($config): void {
            $config->set('billplz.api_key', 'laravel-test-key');
            $config->set('billplz.sandbox', true);
            $config->set('billplz.x_signature_key', 'test-webhook-secret');
            $config->set('billplz.default_api_version', 'v3');

            $config->set('billplz.routes.enabled', true);
            $config->set('billplz.routes.middleware', ['api']);
            $config->set('billplz.webhook_path', 'webhooks/billplz');
            $config->set('billplz.callback_path', 'payments/billplz/return');
        });
    }

    public function test_auto_webhook_route_dispatches_event_when_signature_valid(): void
    {
        Event::fake([BillplzWebhookReceived::class]);

        $rawBody = '{"id":"bill_test_1","state":"paid"}';
        $sig = hash_hmac('sha256', $rawBody, 'test-webhook-secret');

        $response = $this->call('POST', '/webhooks/billplz', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SIGNATURE' => $sig,
        ], $rawBody);

        self::assertSame(204, $response->getStatusCode());
        Event::assertDispatched(BillplzWebhookReceived::class);
    }

    public function test_auto_callback_route_returns_json_without_network_when_api_key_cleared(): void
    {
        config(['billplz.api_key' => '']);
        $this->app->forgetInstance(\Billplz\Client::class);

        $response = $this->getJson('/payments/billplz/return?id=bill_x');

        $response->assertOk();
        $response->assertJson([
            'bill_id' => 'bill_x',
            'state' => 'unknown',
        ]);
    }
}

