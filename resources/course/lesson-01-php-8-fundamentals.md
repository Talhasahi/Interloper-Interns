# Lesson 1: PHP 8 Fundamentals and Modern Syntax

**Module:** 1 — Foundations  
**Level:** Beginner  
**Time:** 60–90 minutes

## Goal

Write modern PHP the way Laravel 12 expects it: strict types, typed properties, clear functions, and readable control flow.

## Why this lesson matters

Laravel is a PHP framework. If your PHP is loose, your Laravel code becomes hard to debug. Modern PHP gives you types, safer defaults, and shorter, clearer code.

## 1. Always start with strict types

Put this at the top of every PHP file you write in this course:

```php
<?php

declare(strict_types=1);
```

Without strict types, PHP quietly converts values:

```php
<?php

function add(int $a, int $b): int
{
    return $a + $b;
}

echo add('2', '3'); // 5, because PHP converts strings to ints
```

With `declare(strict_types=1);`, the same call throws a `TypeError`. That is better. Bugs should fail loudly.

## 2. Variables, types, and null

PHP 8 supports union types and nullable types:

```php
<?php

declare(strict_types=1);

function formatPrice(?float $price): string
{
    if ($price === null) {
        return 'N/A';
    }

    return number_format($price, 2);
}

echo formatPrice(19.5);  // 19.50
echo formatPrice(null);  // N/A
```

Use `===` and `!==` for comparisons. `==` converts types and hides bugs.

```php
<?php

declare(strict_types=1);

var_dump(0 == 'hello'); // true in older mental models — avoid this
var_dump(0 === 'hello'); // false
```

## 3. Functions with explicit types

Always type parameters and return values:

```php
<?php

declare(strict_types=1);

function discountPrice(float $price, float $percent): float
{
    if ($percent < 0 || $percent > 100) {
        throw new InvalidArgumentException('Percent must be between 0 and 100.');
    }

    return round($price - ($price * $percent / 100), 2);
}

echo discountPrice(100.00, 15); // 85
```

Rules for this course:

- Use curly braces, even for one-line `if` statements.
- Return early instead of nesting deeply.
- Name functions with verbs: `calculatePrice`, `isActive`, `formatTitle`.

## 4. Arrays that stay predictable

Use arrays for lists and maps. Keep the shape consistent.

```php
<?php

declare(strict_types=1);

$product = [
    'sku' => 'ABC-100',
    'title' => 'Wireless Mouse',
    'price' => 24.99,
    'in_stock' => true,
];

echo $product['title'];

$skus = ['ABC-100', 'ABC-101', 'ABC-102'];

foreach ($skus as $sku) {
    echo $sku . PHP_EOL;
}
```

Useful array helpers:

```php
<?php

declare(strict_types=1);

$prices = [10, 20, 30];

$withTax = array_map(
    fn (int $price): float => round($price * 1.08, 2),
    $prices,
);

$expensive = array_filter(
    $prices,
    fn (int $price): bool => $price >= 20,
);

$total = array_sum($prices);
```

`fn () =>` is an arrow function. Use it for short one-line callbacks.

## 5. Classes, constructors, and promotion

PHP 8 constructor property promotion removes boilerplate:

```php
<?php

declare(strict_types=1);

final class Product
{
    public function __construct(
        public string $sku,
        public string $title,
        public float $price,
        public bool $inStock = true,
    ) {}

    public function label(): string
    {
        $status = $this->inStock ? 'In stock' : 'Out of stock';

        return "{$this->sku} — {$this->title} ({$status})";
    }
}

$product = new Product('ABC-100', 'Wireless Mouse', 24.99);

echo $product->label();
```

`final` means the class cannot be extended. Use it when a class is a complete unit, which is common in Laravel apps.

## 6. Enums for fixed values

Do not scatter magic strings like `'pending'` and `'failed'` through the code. Use an enum:

```php
<?php

declare(strict_types=1);

enum ListingStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Live = 'live';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Pending => 'Pending upload',
            self::Live => 'Live',
            self::Failed => 'Failed',
        };
    }
}

$status = ListingStatus::Pending;

echo $status->value;   // pending
echo $status->label(); // Pending upload
```

`match` is stricter than `switch`. It does not fall through, and it must handle every case.

## 7. Null-safe operator and null coalescing

```php
<?php

declare(strict_types=1);

$product = null;

$title = $product?->title;          // null, no error
$display = $product?->title ?? 'Untitled product';
```

- `?->` stops if the left side is null.
- `??` uses the right side when the left side is null.

## 8. Exceptions

Throw exceptions for invalid states. Catch them only when you can handle them.

```php
<?php

declare(strict_types=1);

function requireSku(?string $sku): string
{
    if ($sku === null || $sku === '') {
        throw new InvalidArgumentException('SKU is required.');
    }

    return $sku;
}

try {
    echo requireSku('');
} catch (InvalidArgumentException $exception) {
    echo $exception->getMessage();
}
```

## Common mistakes

1. Skipping `declare(strict_types=1);`
2. Using `==` instead of `===`
3. Leaving functions untyped
4. Using magic strings instead of enums
5. Catching `Exception` and ignoring it

## Practice

Create `practice/lesson-01.php` and write:

1. A `Product` class with `sku`, `title`, `price`, and `quantity`.
2. A method `isAvailable(): bool` that returns true when quantity is greater than 0.
3. A `ListingStatus` enum.
4. A function `applyMarkup(float $price, float $percent): float`.
5. Strict types, typed returns, and curly braces everywhere.

Run it:

```bash
php practice/lesson-01.php
```

## Recap

- Strict types catch bugs early.
- Type every parameter and return value.
- Use classes and enums for real domain values.
- Prefer clear, early returns over nested `if` blocks.

## Next

Lesson 2: Laravel 12 application structure.
