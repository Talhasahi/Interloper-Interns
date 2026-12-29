# Lesson 14: Actions, Services, DTOs, and Pipelines

**Module:** 4 — Data, Rules, and Background Work  
**Level:** Intermediate  
**Time:** 80–90 minutes

## Goal

Move business logic out of controllers and Livewire components into small, testable classes.

## Why this lesson matters

When create-product logic lives in a controller, a job, and a Livewire page, the three copies drift apart. One change fixes the UI and forgets the importer.

## 1. Keep controllers thin

A controller should:

1. Receive the request
2. Authorize
3. Call one application class
4. Return a response

```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateProductAction;
use App\Http\Requests\StoreProductRequest;
use Illuminate\Http\RedirectResponse;

final class ProductController extends Controller
{
    public function store(
        StoreProductRequest $request,
        CreateProductAction $createProduct,
    ): RedirectResponse {
        $createProduct->handle($request->validated());

        return redirect()
            ->route('products.index')
            ->with('status', 'Product created.');
    }
}
```

## 2. Actions

An action is one use case: create a product, import a CSV, generate a payload.

```bash
php artisan make:class Actions/CreateProductAction --no-interaction
```

```php
<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Product;

final class CreateProductAction
{
    /**
     * @param  array{sku: string, title: string, price: float|int|string, quantity: int}  $data
     */
    public function handle(array $data): Product
    {
        return Product::query()->create([
            'sku' => $data['sku'],
            'title' => $data['title'],
            'price' => $data['price'],
            'quantity' => $data['quantity'],
        ]);
    }
}
```

The same action can be called from a controller, a Livewire component, a job, or an Artisan command.

## 3. Services

A service holds domain operations that are broader than one click, such as talking to a marketplace API or calculating prices.

```php
<?php

declare(strict_types=1);

namespace App\Services;

final class PriceCalculator
{
    public function applyMarkup(float $cost, float $percent): float
    {
        return round($cost + ($cost * $percent / 100), 2);
    }
}
```

Use a service when several actions share the same domain rules.

## 4. DTOs

A DTO is a typed data bag. It stops giant associative arrays from leaking everywhere.

```php
<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class ProductData
{
    public function __construct(
        public string $sku,
        public string $title,
        public float $price,
        public int $quantity,
    ) {}

    /**
     * @param  array{sku: string, title: string, price: float|int|string, quantity: int|string}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            sku: strtoupper(trim($data['sku'])),
            title: trim($data['title']),
            price: (float) $data['price'],
            quantity: (int) $data['quantity'],
        );
    }
}
```

```php
<?php

$productData = ProductData::fromArray($request->validated());
$createProduct->handle($productData);
```

## 5. Pipelines

Use a pipeline when one input must pass through ordered steps.

```php
<?php

$payload = app(Pipeline::class)
    ->send($product)
    ->through([
        ApplyTitleRules::class,
        ApplyPriceRules::class,
        ApplyBlockRules::class,
    ])
    ->thenReturn();
```

Each step is a class. You can reorder, skip, or test one step alone.

## 6. Enums belong next to this layer

```php
<?php

declare(strict_types=1);

namespace App\Enums;

enum ListingStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Live = 'live';
    case Failed = 'failed';
}
```

Actions should accept and return enums, not loose strings.

## 7. What not to do

- Do not create a `ProductService` with 40 unrelated methods.
- Do not put HTTP request objects deep inside domain actions unless the action is truly HTTP-specific.
- Do not return Blade views from actions.
- Do not hide database writes in a DTO.

## Common mistakes

1. Fat controllers and fat Livewire components
2. Copy-pasted business logic
3. Arrays with unknown keys passed through five classes
4. One mega-service for the whole app
5. Actions that both validate HTTP input and call three external APIs

## Practice

1. Extract `CreateProductAction`.
2. Add `ProductData` DTO.
3. Call the action from both a controller and a Livewire page.
4. Extract `PriceCalculator`.
5. Write a unit test for markup and a feature test for product create.

## Recap

- Controllers and Livewire pages orchestrate.
- Actions perform one use case.
- Services hold shared domain rules.
- DTOs carry typed data.
- Pipelines run ordered steps.

## Next

Lesson 15: Settings, rules engines, and business logic.
