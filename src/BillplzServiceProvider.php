<?php

declare(strict_types=1);

namespace Billplz\Laravel;

use Billplz\Client;
use Illuminate\Support\ServiceProvider;

final class BillplzServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            dirname(__DIR__).'/config/billplz.php',
            'billplz'
        );

        $this->app->singleton(Client::class, function ($app): Client {
            /** @var array<string, mixed> $config */
            $config = $app['config']->get('billplz', []);

            return Client::fromArray($this->normalizeConfig($config));
        });
    }

    public function boot(): void
    {
        $base = dirname(__DIR__);

        if ((bool) $this->app['config']->get('billplz.routes.enabled', true)) {
            $this->loadRoutesFrom($base.'/routes/billplz.php');
        }

        $this->publishes([
            $base.'/config/billplz.php' => $this->app->configPath('billplz.php'),
        ], 'billplz-config');
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array{api_key: string, sandbox: bool, x_signature_key: string, default_api_version: string}
     */
    private function normalizeConfig(array $config): array
    {
        return [
            'api_key' => (string) ($config['api_key'] ?? ''),
            'sandbox' => (bool) ($config['sandbox'] ?? true),
            'x_signature_key' => (string) ($config['x_signature_key'] ?? ''),
            'default_api_version' => (string) ($config['default_api_version'] ?? 'v3'),
        ];
    }
}
