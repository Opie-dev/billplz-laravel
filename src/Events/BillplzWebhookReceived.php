<?php

declare(strict_types=1);

namespace Billplz\Laravel\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Dispatched after the webhook signature is verified and the JSON body is decoded.
 *
 * Listen from your app (e.g. `Event::listen` or `EventServiceProvider`) to update orders, queue jobs, etc.
 */
final class BillplzWebhookReceived
{
    use Dispatchable;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly array $payload,
    ) {}
}
