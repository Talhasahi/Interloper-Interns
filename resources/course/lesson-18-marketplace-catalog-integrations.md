# Lesson 18: External Marketplace and Catalog Integrations

**Module:** 5 — APIs and External Integrations  
**Level:** Advanced  
**Time:** 90–120 minutes

## Goal

Design a clean integration layer that maps your catalog to an external marketplace or shopping feed.

## Why this lesson matters

Each channel wants different fields, categories, and file formats. If product code talks to every API directly, the app becomes a knot of special cases.

## 1. Separate your catalog from their catalog

Your app owns:

- SKU, title, description, price, quantity, images
- Internal categories
- Tenant settings and block rules

The external channel owns:

- Their listing ID
- Their category tree
- Their required attributes
- Their status and errors

Keep a pivot or listing table between them:

```php
Schema::create('channel_listings', function (Blueprint $table): void {
    $table->id();
    $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
    $table->foreignId('product_id')->constrained()->cascadeOnDelete();
    $table->string('channel');
    $table->string('external_id')->nullable();
    $table->string('status')->default('pending');
    $table->json('payload')->nullable();
    $table->text('last_error')->nullable();
    $table->timestamps();

    $table->unique(['tenant_id', 'product_id', 'channel']);
});
```

## 2. A channel interface

```php
<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\ChannelListing;
use App\Models\Product;

interface ChannelClient
{
    public function publish(Product $product): ChannelListing;

    public function update(Product $product): ChannelListing;

    public function delete(Product $product): void;
}
```

Each channel gets its own class:

```php
<?php

declare(strict_types=1);

namespace App\Services\Channels;

use App\Contracts\ChannelClient;
use App\Models\ChannelListing;
use App\Models\Product;

final class ExampleMarketplaceClient implements ChannelClient
{
    public function publish(Product $product): ChannelListing
    {
        $payload = app(BuildListingPayloadAction::class)->handle($product);

        // HTTP call goes here.

        return ChannelListing::query()->updateOrCreate(
            [
                'product_id' => $product->id,
                'channel' => 'example',
            ],
            [
                'status' => 'pending',
                'payload' => $payload,
            ],
        );
    }

    public function update(Product $product): ChannelListing
    {
        return $this->publish($product);
    }

    public function delete(Product $product): void
    {
        ChannelListing::query()
            ->where('product_id', $product->id)
            ->where('channel', 'example')
            ->update(['status' => 'deleted']);
    }
}
```

Jobs depend on the interface, not on one marketplace’s SDK.

## 3. Payload builders

Never send your Eloquent model as JSON. Build the payload the channel asked for.

```php
<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Product;

final class BuildListingPayloadAction
{
    /**
     * @return array<string, mixed>
     */
    public function handle(Product $product): array
    {
        return [
            'sku' => $product->sku,
            'title' => $product->listing_title ?? $product->title,
            'description' => $product->description,
            'price' => [
                'amount' => (float) $product->listing_price,
                'currency' => 'USD',
            ],
            'quantity' => $product->quantity,
            'images' => $product->images->pluck('url')->all(),
            'category_id' => $product->mapped_channel_category_id,
        ];
    }
}
```

Apply title, price, and block rules **before** building the payload.

## 4. Category mapping

Internal category `Office > Mice` may be channel category `12345`.

```php
Schema::create('category_mappings', function (Blueprint $table): void {
    $table->id();
    $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
    $table->foreignId('category_id')->constrained()->cascadeOnDelete();
    $table->string('channel');
    $table->string('external_category_id');
    $table->timestamps();

    $table->unique(['tenant_id', 'category_id', 'channel']);
});
```

If mapping is missing, do not guess. Mark the listing as blocked with a clear reason: `Category is not mapped.`

## 5. Feeds vs live APIs

Some channels accept one product at a time. Others want a file or feed:

- JSON payload
- CSV catalog
- XML feed

The flow is the same:

1. Select eligible products
2. Apply rules
3. Map categories and attributes
4. Generate the channel format
5. Upload or expose the feed
6. Store status

```php
<?php

$products = Product::query()
    ->where('is_blocked', false)
    ->where('quantity', '>', 0)
    ->with(['images', 'category'])
    ->get();
```

## 6. Attribute mapping

Channels often require attributes such as color, size, or brand. Store mappings instead of hardcoding:

```php
[
    'internal_name' => 'Colour',
    'channel_name' => 'color',
    'value_map' => [
        'Grey' => 'Gray',
    ],
]
```

## 7. Keep a sandbox mindset

Before publishing live:

- Use the channel’s sandbox if it has one
- Log payload and response without secrets
- Start with one product
- Confirm update and delete, not only create

## Common mistakes

1. One giant service that knows every channel
2. Sending blocked or unmapped products
3. No local listing record, so you cannot update later
4. Hardcoded category IDs
5. Treating a feed download as success without checking channel errors

## Practice

1. Create `channel_listings` and `category_mappings`.
2. Write `BuildListingPayloadAction`.
3. Implement one fake `ChannelClient` that stores the payload locally.
4. Block publish when category mapping is missing.
5. Add a Livewire page that shows listing status per product.

## Recap

- Your catalog and the channel listing are different records.
- Use a client interface and payload builders.
- Map categories and attributes explicitly.
- Feeds and APIs share the same prepare-then-send flow.

## Next

Lesson 19: Background sync, feeds, retries, and error handling.
