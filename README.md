# Billplz Laravel (`billplz/billplz-laravel`)

Laravel **service provider**, publishable **config**, and **facade** for the Billplz API. Depends on the framework-agnostic **[`billplz/billplz-php`](https://packagist.org/packages/billplz/billplz-php)** package — see that repository’s **README** for full HTTP client usage (bills, collections, payment orders, plain-PHP webhooks, MCP, security notes).

When this package is split to its **own Git repository**, the repo root should contain **only** the Laravel bridge: `src/`, `config/`, `tests/`, and `composer.json`.

---

## Requirements

| Requirement | Notes |
|-------------|--------|
| **PHP** | `^8.4` |
| **Laravel** | Compatible with `illuminate/support` `^11 \| ^12` (see `composer.json`) |
| **Billplz** | [Sign up](https://www.billplz.com/enterprise/signup) · [API docs](https://www.billplz.com/api) |

---

## Installation

```bash
composer require billplz/billplz-laravel
```

This installs **`billplz/billplz-php`** automatically.

Laravel **package discovery** registers the provider and facade by default.

### Quick start (minimal wiring)

- Set your `.env` values (see table below).
- This package **auto-registers** webhook + callback routes by default (middleware `api`).
  - Webhook: `POST /webhooks/billplz`
  - Callback: `GET /payments/billplz/return`

Publish **config** (optional):

```bash
php artisan vendor:publish --tag=billplz-config
```

### Manual routes (optional)

If you disable auto routes (`billplz.routes.enabled=false`), register **webhook** and **browser callback** routes in your app (paths and query-key come from `config/billplz.php`):

```php
// routes/web.php
use Billplz\Laravel\Http\Controllers\BillplzCallbackController;
use Billplz\Laravel\Http\Controllers\BillplzWebhookController;
use Illuminate\Support\Facades\Route;

Route::post(config('billplz.webhook_path'), BillplzWebhookController::class)
    ->name('billplz.webhook');
Route::get(config('billplz.callback_path'), BillplzCallbackController::class)
    ->name('billplz.callback');
```

---

## Environment variables

Set in `.env` (same keys as the core package; see published `config/billplz.php`).

| Variable | Required | Description |
|----------|----------|-------------|
| `BILLPLZ_API_KEY` | Yes (for API calls) | API key (Basic auth username). |
| `BILLPLZ_SANDBOX` | No | `true` = sandbox API (default). |
| `BILLPLZ_X_SIGNATURE_KEY` | Yes (for webhooks) | Webhook HMAC secret (`X-Signature`). |
| `BILLPLZ_DEFAULT_API_VERSION` | No | `v3` / `v4` / `v5` (default `v3`). |

After `vendor:publish --tag=billplz-config`, you can also set **`webhook_path`**, **`callback_path`**, and **`callback_bill_id_query`** in `config/billplz.php` (no env vars required).

---

## Configuration

Merged defaults live in `config/billplz.php` in this package. After publishing, edit `config/billplz.php` in your app or override with `config()->set()` in tests.

---

## Callback URL vs webhook (important)

Billplz uses two different ideas that are easy to confuse in Laravel:

| Mechanism | Who calls it | Purpose | Laravel notes |
|-----------|----------------|---------|----------------|
| **`callback_url`** (bill payload) | **Payer’s browser** after they finish (or abandon) the flow | Return the user to your site — “thank you”, order summary, etc. | Use a normal **`GET`** route (or whatever Billplz documents for that field). **Do not** treat this visit alone as proof of payment: users can hit the URL directly or pay asynchronously. Confirm status with **`$client->bills()->get($id)`** or your DB state updated from a verified webhook. |
| **Webhook** (HTTP callback from Billplz) | **Billplz servers** → your backend | Server-to-server notification (e.g. bill `paid`). | Use a **`POST`** route, verify **`X-Signature`** with `verifyOrThrow()`, return **200** when processed. **Exclude this path from CSRF** (see below). |

Some accounts also configure a **webhook URL in the Billplz dashboard** — align that URL with your Laravel route. Exact fields and behaviour follow [Billplz API](https://www.billplz.com/api) / your collection settings.

### Package controllers (`Billplz\Laravel\Http\Controllers\*`)

- **`BillplzWebhookController`** — verifies `X-Signature`, dispatches **`Billplz\Laravel\Events\BillplzWebhookReceived`** with the decoded JSON **payload** (returns **204**).
- **`BillplzCallbackController`** — reads the bill id from the query string (see `callback_bill_id_query`), optionally calls `bills()->get()`, returns **JSON** `{ "bill_id", "state" }`. Swap in your own controller if you need a redirect or a view.

**CSRF:** exclude the webhook path (same value as `config('billplz.webhook_path')`, **no** leading slash), e.g. in `app/Http/Middleware/VerifyCsrfToken.php`:

```php
protected $except = [
    'webhooks/billplz',
];
```

Laravel 11+ without a dedicated class: use `validateCsrfTokens(except: [...])` in `bootstrap/app.php` — see [Laravel CSRF docs](https://laravel.com/docs/csrf).

Use HTTPS and a correct **`APP_URL`** so `route('billplz.callback')` and `route('billplz.webhook')` resolve to URLs Billplz can call.

### Handle webhooks in your app (event listener)

```php
use Billplz\Laravel\Events\BillplzWebhookReceived;
use Illuminate\Support\Facades\Event;

Event::listen(BillplzWebhookReceived::class, function (BillplzWebhookReceived $event): void {
    $id = $event->payload['id'] ?? null;
    // Queue a job, update DB with idempotency, etc.
});
```

Prefer **queued listeners** for slow work so Billplz gets a fast **204** response.

---

## Usage

### Dependency injection

```php
use Billplz\Client;

final class CheckoutController extends \Illuminate\Routing\Controller
{
    public function __construct(private readonly Client $billplz) {}

    public function store(): void
    {
        $bill = $this->billplz->bills()->create([
            'collection_id' => 'your-collection-id',
            'email' => 'user@example.com',
            'name' => 'User',
            'amount' => 5000, // cents
            'callback_url' => route('billplz.callback'), // browser return — not the webhook URL
            'description' => 'Checkout',
        ]);

        // Redirect payer to Billplz (URL from API response — see Billplz docs, often $bill->raw['url'])
    }
}
```

### Facade

```php
use Billplz\Laravel\Facades\Billplz;

$bill = Billplz::bills()->get($billId);
```

`Billplz\Client` is registered as a **singleton** from config.

---

## Custom controllers (optional)

You can implement your own `POST` webhook and `GET` callback using `Client::signature()->verifyOrThrow()` and the guidance in the table above. The package controllers are optional defaults that dispatch **`BillplzWebhookReceived`** so you rarely need to touch HMAC code.

---

## Development

From this package directory (e.g. `billplz-laravel/` inside the sdk monorepo, or the repo root after you split):

```bash
composer install
composer test
```

Path repository to **`billplz/billplz-php`** (`../billplz-php`) is configured in `composer.json` for sibling-folder monorepo workflows; remove it when this is a standalone Git repository and the core package is only resolved from Packagist.

---

## Related

- **Core SDK:** [`billplz/billplz-php` on Packagist](https://packagist.org/packages/billplz/billplz-php)
- **Community alternative:** [Cyvelnet/laravel-billplz](https://github.com/Cyvelnet/laravel-billplz) (different API design)
