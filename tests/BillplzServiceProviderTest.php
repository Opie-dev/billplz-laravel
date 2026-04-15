<?php

declare(strict_types=1);

namespace Billplz\Laravel\Tests;

use Billplz\Client;
use Billplz\Laravel\BillplzServiceProvider;
use Orchestra\Testbench\TestCase;

final class BillplzServiceProviderTest extends TestCase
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
            $config->set('billplz.x_signature_key', '');
            $config->set('billplz.default_api_version', 'v3');
        });
    }

    public function test_client_resolves_from_container_with_config(): void
    {
        $client = $this->app->make(Client::class);

        self::assertInstanceOf(Client::class, $client);
        self::assertSame('laravel-test-key', $client->config()->apiKey);
    }

    public function test_client_is_singleton(): void
    {
        $a = $this->app->make(Client::class);
        $b = $this->app->make(Client::class);

        self::assertSame($a, $b);
    }
}
