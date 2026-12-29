# Lesson 13: Caching, Indexing, and Query Performance

**Module:** 4 — Data, Rules, and Background Work  
**Level:** Intermediate  
**Time:** 80–90 minutes

## Goal

Make list pages and lookups fast with indexes, eager loading, pagination, and Redis cache.

## Why this lesson matters

A catalog with 50 products feels fine. A catalog with 500,000 products exposes every missing index and every N+1 query.

> **Companion app:** This course app uses the database cache and queue drivers so it can run without Redis. The catalog lab is search-only. Use the lesson for indexes, eager loading, and `Cache::remember()` in a Redis-backed app.

## 1. Measure before you guess

Log queries in a local service provider:

```php
<?php

use Illuminate\Support\Facades\DB;

DB::listen(function ($query): void {
    logger()->debug($query->sql, [
        'bindings' => $query->bindings,
        'time' => $query->time,
    ]);
});
```

Or use Laravel Debugbar / Telescope in development.

Ask:

- How many queries did this page run?
- Which query is slow?
- Is the page loading more rows than it shows?

## 2. Indexes

An index helps the database find rows without scanning the whole table.

Add indexes for columns used in:

- `WHERE`
- `JOIN`
- `ORDER BY`
- unique lookups

```php
$table->index('tenant_id');
$table->index(['tenant_id', 'status']);
$table->unique(['tenant_id', 'sku']);
```

A composite index should match the query. This query:

```php
Product::query()
    ->where('tenant_id', $tenantId)
    ->where('status', 'live')
    ->orderBy('updated_at');
```

benefits from an index starting with `tenant_id`, then `status`.

Do not index every column. Unused indexes slow down writes.

## 3. Select only what you need

```php
<?php

$products = Product::query()
    ->select(['id', 'sku', 'title', 'price'])
    ->paginate(25);
```

Avoid `SELECT *` on wide tables that include large descriptions or JSON payloads.

## 4. Pagination and chunking

UI lists:

```php
<?php

Product::query()->latest()->paginate(25);
```

Background processing:

```php
<?php

Product::query()
    ->where('status', 'pending')
    ->orderBy('id')
    ->chunkById(200, function ($products): void {
        foreach ($products as $product) {
            // process one product
        }
    });
```

`chunkById` is safer than `chunk` when rows are being updated.

## 5. Eager loading, again

```php
<?php

$products = Product::query()
    ->with(['category:id,name', 'images:id,product_id,url'])
    ->paginate(25);
```

If a page shows 25 products and runs 80 queries, you still have an N+1 problem.

## 6. Cache expensive reads

```php
<?php

use Illuminate\Support\Facades\Cache;

$categories = Cache::remember(
    "tenant:{$tenantId}:categories",
    now()->addMinutes(10),
    fn () => Category::query()->orderBy('name')->get(),
);
```

Clear cache when data changes:

```php
<?php

Cache::forget("tenant:{$tenantId}:categories");
```

Cache rules:

- Include tenant ID in the key.
- Cache read-heavy, rarely changing data.
- Do not cache user-specific secrets in a shared key.
- Always have a way to invalidate.

## 7. Redis as cache

```env
CACHE_STORE=redis
```

Redis is fast for short-lived keys: settings, category trees, rate limits, and dashboard counts.

```php
<?php

$count = Cache::remember(
    "tenant:{$tenantId}:products:count",
    now()->addMinute(),
    fn () => Product::query()->count(),
);
```

## 8. Avoid work in loops

Bad:

```php
<?php

foreach ($products as $product) {
    $product->update(['price' => $product->price * 1.1]);
}
```

Better for a simple bulk change:

```php
<?php

Product::query()
    ->where('is_active', true)
    ->update([
        'updated_at' => now(),
    ]);
```

For real bulk updates, use a set-based query or a queued chunk. The point is: 5,000 PHP updates are slower than one well-written database update.

## Common mistakes

1. Optimizing without measuring
2. Missing tenant composite indexes
3. Caching without tenant ID in the key
4. Using `get()` for a table page
5. Eager loading every relation “just in case”

## Practice

1. Seed 1,000 products.
2. Build a products page and count its queries.
3. Add eager loading and pagination.
4. Add a composite index for tenant + status.
5. Cache the category list per tenant and clear it when a category is saved.

## Recap

- Measure queries first.
- Index the columns you filter and join.
- Paginate UI, chunk background work.
- Cache with tenant-aware keys and invalidation.

## Next

Lesson 14: Actions, services, DTOs, and pipelines.
