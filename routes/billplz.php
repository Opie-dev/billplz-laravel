<?php

declare(strict_types=1);

use Billplz\Laravel\Http\Controllers\BillplzCallbackController;
use Billplz\Laravel\Http\Controllers\BillplzWebhookController;
use Illuminate\Support\Facades\Route;

/** @var string $webhookPath */
$webhookPath = (string) config('billplz.webhook_path', 'webhooks/billplz');
/** @var string $callbackPath */
$callbackPath = (string) config('billplz.callback_path', 'payments/billplz/return');
/** @var array<int, string> $middleware */
$middleware = (array) config('billplz.routes.middleware', ['api']);

Route::middleware($middleware)->group(function () use ($webhookPath, $callbackPath): void {
    Route::post($webhookPath, BillplzWebhookController::class)->name('billplz.webhook');
    Route::get($callbackPath, BillplzCallbackController::class)->name('billplz.callback');
});

