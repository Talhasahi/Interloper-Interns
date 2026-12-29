# Lesson 16: REST APIs, HTTP Clients, and Webhooks

**Module:** 5 — APIs and External Integrations  
**Level:** Intermediate  
**Time:** 90 minutes

## Goal

Call external HTTP APIs from Laravel, expose your own JSON endpoints, and receive webhooks safely.

## Why this lesson matters

Marketplace and catalog systems talk over HTTP. Your app must send clean requests, handle failures, and accept incoming events without trusting them blindly.

> **Companion app:** This course app has no `routes/api.php` and no Sanctum. The listing board stores a demo payload so you can see the JSON shape. Build real API routes in a Laravel app that has API routing enabled.

## 1. Laravel HTTP client

```php
<?php

use Illuminate\Support\Facades\Http;
use RuntimeException;

$response = Http::timeout(15)
    ->acceptJson()
    ->get('https://api.example.com/products/ABC-100');

if ($response->failed()) {
    throw new RuntimeException('Product lookup failed.');
}

$data = $response->json();
```

POST JSON:

```php
<?php

$response = Http::withToken($token)
    ->acceptJson()
    ->post('https://api.example.com/listings', [
        'sku' => 'ABC-100',
        'title' => 'Wireless Mouse',
        'price' => 24.99,
    ]);
```

Always set a timeout. A hung API should not hang your worker forever.

## 2. Handle status codes

```php
<?php

use RuntimeException;

if ($response->status() === 429) {
    throw new RuntimeException('Rate limited. Retry later.');
}

if ($response->unauthorized()) {
    throw new RuntimeException('API token is invalid.');
}

$response->throw();
```

Log the status and a safe subset of the body. Do not log access tokens.

## 3. Your own API routes

In Laravel 12, API routes usually live in `routes/api.php`. Enable them with `php artisan install:api` if the file is missing. Sanctum is the usual token guard for first-party and mobile clients.

```php
<?php

use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/products', [ProductController::class, 'index']);
    Route::post('/products', [ProductController::class, 'store']);
});
```

Return JSON resources, not raw models, when the API is public to other apps:

```bash
php artisan make:resource ProductResource --no-interaction
```

```php
<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'title' => $this->title,
            'price' => $this->price,
        ];
    }
}
```

## 4. API validation

Use Form Requests for API writes too. Return 422 with errors. Do not invent a second validation style.

```php
<?php

public function store(StoreProductRequest $request): ProductResource
{
    $product = Product::query()->create($request->validated());

    return new ProductResource($product);
}
```

## 5. Webhooks

A webhook is an HTTP POST from another system: “listing approved,” “order created,” “feed finished.”

```php
<?php

Route::post('/webhooks/marketplace', MarketplaceWebhookController::class);
```

Verify the signature before doing work:

```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class MarketplaceWebhookController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $payload = $request->getContent();
        $signature = (string) $request->header('X-Signature');
        $expected = hash_hmac('sha256', $payload, config('services.marketplace.webhook_secret'));

        if (! hash_equals($expected, $signature)) {
            abort(401, 'Invalid signature.');
        }

        ProcessMarketplaceWebhookJob::dispatch($request->all()); // queue a job class you create with make:job

        return response()->noContent();
    }
}
```

Return quickly. Process the event on a queue.

## 6. Idempotent webhook handling

Providers retry webhooks. Store an event ID and ignore duplicates:

```php
<?php

$eventId = $payload['id'];

if (WebhookEvent::query()->where('event_id', $eventId)->exists()) {
    return;
}

WebhookEvent::query()->create([
    'event_id' => $eventId,
    'payload' => $payload,
]);
```

## 7. Retries for outbound calls

```php
<?php

$response = Http::retry(3, 200)
    ->timeout(15)
    ->post($url, $payload);
```

Retry only when it is safe. Retrying a “create listing” call can create duplicates unless the API supports idempotency keys.

## Common mistakes

1. No HTTP timeout
2. Logging tokens
3. Doing heavy webhook work before returning 200
4. Trusting webhook payloads without a signature
5. Retrying non-idempotent POST requests blindly

## Practice

1. Call a public JSON API with Laravel HTTP and dump the result.
2. Create an authenticated `/api/products` endpoint.
3. Return a `ProductResource`.
4. Add a webhook route that checks an HMAC signature.
5. Dispatch a job from the webhook and ignore duplicate event IDs.

## Recap

- Use Laravel’s HTTP client with timeouts.
- Keep your own API validated and resource-shaped.
- Verify webhooks, queue the work, and handle duplicates.

## Next

Lesson 17: OAuth and third-party API authentication.
