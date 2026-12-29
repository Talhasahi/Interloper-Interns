# Lesson 4: Eloquent Models, Relationships, and Queries

**Module:** 1 — Foundations  
**Level:** Beginner  
**Time:** 90 minutes

## Goal

Use Eloquent to read and write database records, define relationships, and avoid N+1 queries.

## Why this lesson matters

Almost every Laravel feature is “load some models, change them, save them.” If your queries are messy, pages become slow and tenant data can leak.

## 1. Create a model

```bash
php artisan make:model Product -mf --no-interaction
```

`app/Models/Product.php`:

```php
<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'sku',
        'title',
        'price',
        'quantity',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'quantity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }
}
```

Notes:

- `$fillable` is the allow-list for mass assignment.
- `casts()` converts database values into PHP types.
- Relationship methods always declare a return type.

## 2. Create, read, update, delete

```php
<?php

declare(strict_types=1);

use App\Models\Product;

$product = Product::query()->create([
    'sku' => 'ABC-100',
    'title' => 'Wireless Mouse',
    'price' => 24.99,
    'quantity' => 12,
    'is_active' => true,
]);

$product = Product::query()->where('sku', 'ABC-100')->firstOrFail();

$product->update([
    'price' => 22.50,
]);

$product->delete();
```

Prefer `Model::query()` as the start of a query. It is explicit and easier to chain.

## 3. Common query patterns

```php
<?php

declare(strict_types=1);

use App\Models\Product;

$active = Product::query()
    ->where('is_active', true)
    ->orderBy('title')
    ->get();

$cheap = Product::query()
    ->where('price', '<', 20)
    ->where('quantity', '>', 0)
    ->limit(10)
    ->get();

$count = Product::query()->where('is_active', true)->count();

$exists = Product::query()->where('sku', 'ABC-100')->exists();
```

Search:

```php
<?php

declare(strict_types=1);

use App\Models\Product;

$term = 'mouse';

$products = Product::query()
    ->where('title', 'like', "%{$term}%")
    ->orWhere('sku', 'like', "%{$term}%")
    ->get();
```

When mixing `orWhere`, wrap conditions:

```php
<?php

declare(strict_types=1);

use App\Models\Product;

$term = 'mouse';

$products = Product::query()
    ->where('is_active', true)
    ->where(function ($query) use ($term): void {
        $query->where('title', 'like', "%{$term}%")
            ->orWhere('sku', 'like', "%{$term}%");
    })
    ->get();
```

## 4. Relationships

### One to many

A category has many products. A product belongs to one category.

```php
<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Category extends Model
{
    protected $fillable = ['name'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
```

```php
<?php

$category = Category::query()->findOrFail(1);
$products = $category->products;
```

### Many to many

A product can be listed on many marketplaces. A marketplace has many products.

Pivot table: `marketplace_products`

```php
<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

final class Product extends Model
{
    public function marketplaces(): BelongsToMany
    {
        return $this->belongsToMany(Marketplace::class, 'marketplace_products')
            ->withPivot(['status', 'listing_id'])
            ->withTimestamps();
    }
}
```

```php
<?php

$product->marketplaces()->attach($marketplaceId, [
    'status' => 'pending',
]);
```

## 5. Eager loading prevents N+1

Bad:

```php
<?php

$products = Product::query()->get();

foreach ($products as $product) {
    echo $product->category->name; // one extra query per product
}
```

Good:

```php
<?php

$products = Product::query()
    ->with('category')
    ->get();

foreach ($products as $product) {
    echo $product->category->name;
}
```

Load nested relations too:

```php
<?php

$products = Product::query()
    ->with(['category', 'images'])
    ->get();
```

## 6. Factories for tests and local data

`database/factories/ProductFactory.php`:

```php
<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Product>
 */
final class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'sku' => strtoupper(fake()->unique()->bothify('SKU-####')),
            'title' => fake()->words(3, true),
            'price' => fake()->randomFloat(2, 5, 200),
            'quantity' => fake()->numberBetween(0, 50),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
```

```php
<?php

Product::factory()->count(10)->create();
Product::factory()->inactive()->create();
```

## 7. Pagination

Do not load thousands of rows into a table.

```php
<?php

$products = Product::query()
    ->with('category')
    ->latest()
    ->paginate(25);
```

```blade
@foreach ($products as $product)
    <p>{{ $product->title }}</p>
@endforeach

{{ $products->links() }}
```

## Common mistakes

1. Using `DB::table()` when a model already exists
2. Forgetting `$fillable` and then wondering why `create()` saved nothing
3. Looping relations without `with()`
4. Using `get()` when you only need `first()` or `exists()`
5. Putting query logic in Blade views

## Practice

1. Create `Category` and `Product` models, migrations, and factories.
2. Relate them: category has many products.
3. Seed 3 categories and 20 products.
4. Write a route `/products` that lists active products with category names, paginated.
5. Confirm with Telescope, Debugbar, or query log that categories are eager loaded.

## Recap

- Models represent tables.
- Relationships replace manual joins for everyday work.
- Eager loading keeps list pages fast.
- Factories make tests and local data cheap.

## Next

Lesson 5: Migrations, schema design, and PostgreSQL.
