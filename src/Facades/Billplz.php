<?php

declare(strict_types=1);

namespace Billplz\Laravel\Facades;

use Billplz\Client;
use Illuminate\Support\Facades\Facade;

/**
 * @mixin \Billplz\Client
 */
final class Billplz extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return Client::class;
    }
}
