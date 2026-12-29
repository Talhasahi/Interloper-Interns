# Lesson 12: Queues, Jobs, Batches, and Redis

**Module:** 4 — Data, Rules, and Background Work  
**Level:** Intermediate  
**Time:** 90–120 minutes

## Goal

Move slow work out of the web request, run it on Redis queues, retry failures, and process bulk work in batches.

## Why this lesson matters

Imports, image downloads, and marketplace uploads take seconds or minutes. If they run during a page request, the browser times out and the user clicks again.

## 1. Queue basics

A job is a class that can run later.

```bash
php artisan make:job ImportProductsJob --no-interaction
```

```php
<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\PromoteStagingProductsAction;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class ImportProductsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public int $tenantId,
        public string $path,
    ) {}

    public function handle(PromoteStagingProductsAction $promote): void
    {
        app()->instance('tenant_id', $this->tenantId);

        $promote->handle($this->path);
    }
}
```

Dispatch it:

```php
<?php

ImportProductsJob::dispatch($tenantId, $path);
```

The controller returns immediately:

```php
<?php

return redirect()
    ->route('imports.index')
    ->with('status', 'Import started.');
```

## 2. Redis and workers

`.env`:

```env
QUEUE_CONNECTION=redis
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

Start a worker:

```bash
php artisan queue:work --tries=3
```

In production, a process manager keeps workers alive. Laravel Horizon is the usual Redis dashboard and supervisor.

During local work, if jobs “do nothing,” the worker is usually not running.

> **Project lab boundary:** The listing board calls `PublishDemoListingJob::dispatchSync()`, so it completes the job in the current request and can show the result immediately. This is deliberate for a self-contained lab; it does not demonstrate a background worker. To try actual queueing, use `dispatch()` as shown above, configure a queue connection, and run `php artisan queue:work` in a separate terminal.

## 3. Failed jobs and retries

If `handle()` throws, Laravel retries until `$tries` is exhausted, then stores the job in `failed_jobs`.

```php
<?php

public function failed(?Throwable $exception): void
{
    logger()->error('Import failed', [
        'tenant_id' => $this->tenantId,
        'message' => $exception?->getMessage(),
    ]);
}
```

Retry from the CLI:

```bash
php artisan queue:failed
php artisan queue:retry all
```

Make jobs **idempotent** when you can. Running the same import twice should not create duplicate products.

## 4. Batches

Use a batch when many jobs belong to one user action, such as “upload 500 products.”

```php
<?php

use App\Jobs\UploadProductJob;
use Illuminate\Support\Facades\Bus;

$jobs = $productIds->map(
    fn (int $productId) => new UploadProductJob($tenantId, $productId),
);

$batch = Bus::batch($jobs)
    ->name('Upload products')
    ->allowFailures()
    ->dispatch();
```

Then show progress:

```php
<?php

$batch = Bus::findBatch($batchId);

$progress = $batch?->progress();
```

Create the batch table first:

```bash
php artisan make:queue-batches-table --no-interaction
php artisan migrate
```

## 5. Timeouts and uniqueness

```php
<?php

final class UploadProductJob implements ShouldQueue
{
    public int $timeout = 60;
    public int $tries = 5;

    public function backoff(): array
    {
        return [10, 30, 60];
    }
}
```

Backoff means: wait 10 seconds, then 30, then 60. That is kinder to rate-limited APIs.

## 6. Tenant-aware jobs

Always pass `tenantId` into the job. Restore it in `handle()`. Do not rely on session.

```php
<?php

public function handle(): void
{
    app()->instance('tenant_id', $this->tenantId);

    $product = Product::query()->findOrFail($this->productId);
}
```

## 7. Do not serialize huge models unless you mean to

Laravel can serialize Eloquent models onto the queue. That is convenient, but the job then reloads the model later. For bulk work, passing IDs is often clearer:

```php
<?php

UploadProductJob::dispatch($tenantId, $product->id);
```

## Common mistakes

1. Running imports in the controller
2. Forgetting to start `queue:work`
3. Jobs that are not tenant-aware
4. No retry or failed-job handling
5. Dispatching 10,000 jobs with no batch or progress UI

## Practice

1. Switch the queue to Redis, or use `database` if Redis is not ready.
2. Move CSV promotion into `ImportProductsJob`.
3. Start a worker and upload a file.
4. Force a failure and inspect `failed_jobs`.
5. Create a batch of 5 fake upload jobs and print progress.

## Recap

- Slow work belongs on a queue.
- Workers must be running.
- Jobs should restore tenant context.
- Batches group bulk work and report progress.
- Retries need backoff and idempotent handlers.

## Next

Lesson 13: Caching, indexing, and query performance.
