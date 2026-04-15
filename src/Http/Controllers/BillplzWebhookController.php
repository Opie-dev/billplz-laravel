<?php

declare(strict_types=1);

namespace Billplz\Laravel\Http\Controllers;

use Billplz\Client;
use Billplz\Exceptions\InvalidSignatureException;
use Billplz\Laravel\Events\BillplzWebhookReceived;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

/**
 * Verifies webhook `X-Signature`, dispatches {@see BillplzWebhookReceived}, returns **204**.
 */
final class BillplzWebhookController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $client = app(Client::class);
        $rawBody = $request->getContent();
        $header = (string) $request->header('X-Signature', '');

        try {
            $client->signature()->verifyOrThrow(
                $rawBody,
                $header,
                $client->config()->xSignatureKey
            );
        } catch (InvalidSignatureException) {
            abort(403);
        }

        /** @var array<string, mixed> $payload */
        $payload = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);

        BillplzWebhookReceived::dispatch($payload);

        return response()->noContent();
    }
}
