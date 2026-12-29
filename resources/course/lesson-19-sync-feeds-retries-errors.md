# Lesson 19: Background Sync, Feeds, Retries, and Error Handling

**Module:** 5 — APIs and External Integrations  
**Level:** Advanced  
**Time:** 90–120 minutes

## Goal

Run listing sync in the background, track feed status, retry temporary failures, and keep permanent errors visible to users.

## Why this lesson matters

External APIs fail. Tokens expire. Rate limits hit. A production integration is mostly status tracking and recovery, not the happy-path POST.

## 1. Sync is a state machine

A listing usually moves through states:

```text
draft -> pending -> submitted -> live
                 -> failed
live -> updating -> live
live -> deleting -> deleted
```

Store the state. Do not infer it from “maybe the job ran.”

```php
<?php

$listing->update([
    'status' => 'submitted',
    'last_error' => null,
]);
```

## 2. One job, one listing

```php
<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\ChannelClient;
use App\Models\ChannelListing;
use App\Models\Product;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

final class PublishListingJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(
        public int $tenantId,
        public int $productId,
    ) {}

    public function backoff(): array
    {
        return [15, 60, 180];
    }

    public function handle(ChannelClient $client): void
    {
        app()->instance('tenant_id', $this->tenantId);

        $product = Product::query()->with('images')->findOrFail($this->productId);

        if ($product->is_blocked) {
            ChannelListing::query()->updateOrCreate(
                [
                    'product_id' => $product->id,
                    'channel' => 'example',
                ],
                [
                    'status' => 'blocked',
                    'last_error' => $product->block_reason,
                ],
            );

            return;
        }

        $client->publish($product);
    }

    public function failed(?Throwable $exception): void
    {
        app()->instance('tenant_id', $this->tenantId);

        ChannelListing::query()->updateOrCreate(
            [
                'product_id' => $this->productId,
                'channel' => 'example',
            ],
            [
                'status' => 'failed',
                'last_error' => $exception?->getMessage(),
            ],
        );
    }
}
```

## 3. Temporary vs permanent errors

| Type | Examples | What to do |
| --- | --- | --- |
| Temporary | Timeout, 429, 503 | Retry with backoff |
| Auth | 401 after refresh | Stop and ask user to reconnect |
| Validation | Missing category, invalid price | Fail permanently and show the message |
| Not found | External listing deleted | Recreate or mark deleted |

```php
<?php

if ($response->status() === 429) {
    $this->release(60);

    return;
}

if ($response->status() === 422) {
    $listing->update([
        'status' => 'failed',
        'last_error' => $response->json('message'),
    ]);

    return;
}
```

Do not retry a 422 forever. The payload will not become valid by waiting.

## 4. Feed status

Bulk channels often return a feed ID. Save it and poll later.

```php
Schema::create('feed_statuses', function (Blueprint $table): void {
    $table->id();
    $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
    $table->string('channel');
    $table->string('feed_id');
    $table->string('status')->default('submitted');
    $table->unsignedInteger('success_count')->default(0);
    $table->unsignedInteger('error_count')->default(0);
    $table->json('errors')->nullable();
    $table->timestamps();
});
```

Poll job:

```php
<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\MarketplaceFeed;
use App\Services\MarketplaceFeedClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class PollMarketplaceFeedJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $tenantId,
        public int $feedId,
    ) {}

    public function handle(MarketplaceFeedClient $client): void
    {
        $feed = MarketplaceFeed::query()
            ->where('tenant_id', $this->tenantId)
            ->findOrFail($this->feedId);

        $status = $client->feedStatus($feed->feed_id);

        $feed->update([
            'status' => $status['state'],
            'success_count' => $status['success_count'],
            'error_count' => $status['error_count'],
            'errors' => $status['errors'],
        ]);

        if ($status['state'] === 'processing') {
            self::dispatch($this->tenantId, $feed->id)->delay(now()->addMinutes(2));
        }
    }
}
```

## 5. User-facing error pages

Operators need:

- Failed listings
- Last error text
- Retry button
- Filter by channel and status

A retry button should dispatch the same job, not invent a second code path.

```php
<?php

public function retry(int $listingId): void
{
    $listing = ChannelListing::query()->findOrFail($listingId);

    PublishListingJob::dispatch($listing->tenant_id, $listing->product_id);
}
```

## 6. Scheduled sync

Use the scheduler for regular work: refresh inventory, poll feeds, rotate stale listings.

`routes/console.php`:

```php
<?php

use Illuminate\Support\Facades\Schedule;

Schedule::job(new PollOpenFeedsJob)->everyFiveMinutes();
Schedule::command('listings:sync-inventory')->hourly();
```

Keep scheduled commands tenant-aware. Loop tenants, then dispatch jobs.

## 7. Observability

Log structured context:

```php
<?php

logger()->warning('Listing publish failed', [
    'tenant_id' => $this->tenantId,
    'product_id' => $this->productId,
    'channel' => 'example',
    'status' => $response->status(),
]);
```

Never log tokens. Do log enough IDs to find the listing later.

## Common mistakes

1. No local status, only “job dispatched”
2. Retrying validation errors
3. Swallowing exceptions
4. Polling feeds in the browser request
5. A retry button that uses different logic from the original job

## Practice

1. Add listing statuses: pending, submitted, live, failed, blocked.
2. Dispatch `PublishListingJob` for one product.
3. Simulate a 429 and release the job.
4. Simulate a 422 and store `last_error`.
5. Build a failed-listings page with a retry action.

## Recap

- Sync is a stored state machine.
- Retry temporary errors. Surface permanent errors.
- Feeds need IDs, polling, and counts.
- Users must see failures and retry them.

## Module 5 lab

Connect one fake or sandbox channel:

- Save OAuth or API tokens
- Build a payload
- Publish on a queue
- Store listing status
- Show errors and retry

## Next

Lesson 20: Testing, Livewire tests, and debugging.
