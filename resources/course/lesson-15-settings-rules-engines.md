# Lesson 15: Settings, Rules Engines, and Business Logic

**Module:** 4 — Data, Rules, and Background Work  
**Level:** Intermediate to Advanced  
**Time:** 90 minutes

## Goal

Store tenant settings, apply pricing and filter rules in a predictable order, and keep those rules testable.

## Why this lesson matters

Two tenants can sell the same product with different markups, shipping rules, and blocked vendors. Hardcoding those decisions in upload code becomes unmaintainable.

## 1. Settings are data, not code

A tenant setting belongs in the database:

```php
Schema::create('price_settings', function (Blueprint $table): void {
    $table->id();
    $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
    $table->decimal('markup_percent', 8, 2)->default(0);
    $table->decimal('minimum_price', 10, 2)->nullable();
    $table->timestamps();

    $table->unique('tenant_id');
});
```

```php
<?php

$price = $calculator->sellingPrice(
    cost: (float) $product->cost,
    markupPercent: (float) $settings->markup_percent,
    minimumPrice: $settings->minimum_price,
);
```

If a manager changes markup, no deploy is required.

## 2. A small pricing engine

```php
<?php

declare(strict_types=1);

namespace App\Services;

final class PriceCalculator
{
    public function sellingPrice(
        float $cost,
        float $markupPercent,
        ?float $minimumPrice = null,
    ): float {
        $price = round($cost + ($cost * $markupPercent / 100), 2);

        if ($minimumPrice !== null && $price < $minimumPrice) {
            return round($minimumPrice, 2);
        }

        return $price;
    }
}
```

Keep money math in one class. Do not sprinkle `* 1.15` through jobs and views.

## 3. Range rules

Price ranges are common:

| Cost from | Cost to | Markup |
| --- | --- | --- |
| 0 | 20 | 40% |
| 20.01 | 100 | 25% |
| 100.01 | null | 15% |

```php
<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PriceRange;

final class PriceRangeResolver
{
    public function markupFor(float $cost): float
    {
        $range = PriceRange::query()
            ->where('min_cost', '<=', $cost)
            ->where(function ($query) use ($cost): void {
                $query->whereNull('max_cost')
                    ->orWhere('max_cost', '>=', $cost);
            })
            ->orderBy('min_cost')
            ->first();

        return (float) ($range?->markup_percent ?? 0);
    }
}
```

Test the edges: 20.00, 20.01, and a cost above every range.

## 4. Rules engines for blocking

A block rule answers: should this product be held back?

Examples:

- Block a vendor
- Block a category
- Block titles containing a keyword
- Block prices under 5.00
- Allow a specific product as an exception

```php
<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;

final class ProductBlockChecker
{
    public function reason(Product $product): ?string
    {
        if ($product->vendor?->is_blocked) {
            return 'Vendor is blocked.';
        }

        if ($product->price < 5) {
            return 'Price is below the minimum.';
        }

        if (str_contains(strtolower($product->title), 'recalled')) {
            return 'Title contains a blocked keyword.';
        }

        return null;
    }

    public function isBlocked(Product $product): bool
    {
        return $this->reason($product) !== null;
    }
}
```

Always store the reason. Users need to know why a product did not upload.

## 5. Priority and exceptions

When several rules exist, define order:

1. Product-level exception: always allow
2. Product-level block
3. Vendor block
4. Category block
5. Keyword block
6. Price block

```php
<?php

if ($product->blockExclusion()->exists()) {
    return null; // blockExclusion() is a hasOne/hasMany relationship you define on Product
}
```

Exceptions must be explicit. Hidden exceptions become support tickets.

## 6. Apply rules in one processor

```php
<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Product;
use App\Services\PriceCalculator;
use App\Services\ProductBlockChecker;

final class PrepareProductForListingAction
{
    public function __construct(
        private PriceCalculator $prices,
        private ProductBlockChecker $blocks,
    ) {}

    public function handle(Product $product): Product
    {
        $reason = $this->blocks->reason($product);

        $product->forceFill([
            'listing_price' => $this->prices->sellingPrice(
                cost: (float) $product->cost,
                markupPercent: 20,
            ),
            'is_blocked' => $reason !== null,
            'block_reason' => $reason,
        ])->save();

        return $product;
    }
}
```

Upload jobs should call this action. They should not reimplement pricing.

## 7. Settings UI

A settings page is a Livewire form:

- Load current tenant settings
- Validate numbers and ranges
- Save
- Recalculate affected products on a queue if needed

Do not recalculate 100,000 products inside the save request.

## Common mistakes

1. Hardcoding markup in upload jobs
2. Block rules with no stored reason
3. Overlapping price ranges with no order
4. Exceptions that nobody can see in the UI
5. Recalculating the whole catalog during a web request

## Practice

1. Create price settings for the current tenant.
2. Implement `PriceCalculator` with markup and minimum price.
3. Add a keyword block rule and a vendor block rule.
4. Store `is_blocked` and `block_reason` on the product.
5. Write tests for markup, minimum price, and each block rule.

## Recap

- Tenant settings belong in the database.
- Pricing and blocking are domain rules, not view logic.
- Rule order and exceptions must be explicit.
- Heavy recalculation belongs on a queue.

## Module 4 lab

Build an import and rules flow:

- Upload a CSV
- Stage and validate rows
- Process the import on a queue
- Apply markup and block rules
- Show imported, blocked, and failed counts

## Next

Lesson 16: REST APIs, HTTP clients, and webhooks.
