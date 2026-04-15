<?php

declare(strict_types=1);

namespace Billplz\Laravel\Tests;

use Billplz\Laravel\BillplzServiceProvider;
use Billplz\Laravel\Events\BillplzWebhookReceived;
use Billplz\Laravel\Http\Controllers\BillplzCallbackController;
use Billplz\Laravel\Http\Controllers\BillplzWebhookController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\TestCase;

final class BillplzHttpControllersTest extends TestCase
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
            $config->set('billplz.routes.enabled', false);
        });
    }

    protected function defineRoutes($router): void
    {
        Route::post('/webhooks/billplz', [BillplzWebhookController::class, '__invoke']);
        Route::get('/payments/billplz/return', [BillplzCallbackController::class, '__invoke'])
            ->name('billplz.callback');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
    }

    public function test_webhook_dispatches_event_when_signature_valid(): void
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
        Event::assertDispatched(BillplzWebhookReceived::class, function (BillplzWebhookReceived $e): bool {
            return $e->payload['id'] === 'bill_test_1' && $e->payload['state'] === 'paid';
        });
    }

    public function test_webhook_rejects_invalid_signature(): void
    {
        Event::fake([BillplzWebhookReceived::class]);

        $rawBody = '{"id":"x"}';

        $response = $this->call('POST', '/webhooks/billplz', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SIGNATURE' => 'deadbeef',
        ], $rawBody);

        self::assertSame(403, $response->getStatusCode());
        Event::assertNotDispatched(BillplzWebhookReceived::class);
    }

    public function test_callback_returns_json_without_network_when_api_key_cleared(): void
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
