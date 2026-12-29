# Lesson 5: Migrations, Schema Design, and PostgreSQL

**Module:** 1 — Foundations  
**Level:** Beginner  
**Time:** 80–90 minutes

## Goal

Design tables that match the domain, write safe migrations, and use indexes, foreign keys, and constraints.

## Why this lesson matters

Application bugs can be patched. Bad schema follows you for years. Marketplace and SaaS apps store products, tenants, settings, and sync status. Those tables must be explicit.

> **Project database:** The companion app uses SQLite for easy local setup. This lesson's later connection and JSON examples are PostgreSQL-specific. The migration and schema ideas are shared, but database-specific behavior can differ; keep the app on SQLite unless you intentionally configure PostgreSQL.

## 1. What a migration is

A migration is a versioned PHP file that changes the database.

```bash
php artisan make:migration create_products_table --no-interaction
php artisan migrate
php artisan migrate:rollback
php artisan migrate:status
```

Never edit production tables by hand if a migration can do it. The migration history is the source of truth.

## 2. A solid products table

```php
<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->string('sku');
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->unsignedInteger('quantity')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique('sku');
            $table->index(['is_active', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
```

## 3. Schema design rules

1. **Name tables as plural snake_case:** `products`, `marketplace_products`.
2. **Every table gets `id` and `timestamps` unless there is a reason not to.**
3. **Use foreign keys** so orphan rows cannot exist.
4. **Use the right type:**
   - money: `decimal(10, 2)`, never `float`
   - flags: `boolean`
   - status: `string` plus app enum, or a native enum if you choose that
   - JSON settings: `json`
5. **Index columns you filter or join on:** `tenant_id`, `sku`, `status`, foreign keys.

## 4. Pivot tables

A product can belong to many marketplaces:

```php
<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('marketplace_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('pending');
            $table->string('listing_id')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'marketplace_id']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_products');
    }
};
```

The unique pair stops duplicate listings of the same product on the same marketplace.

## 5. Changing a table later

When you modify a column, restate the full definition. Laravel can drop attributes you omit.

```php
<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('brand')->nullable()->after('title');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('brand');
        });
    }
};
```

`after()` is MySQL-oriented. PostgreSQL ignores column order. That is fine.

## 6. PostgreSQL notes

PostgreSQL is a strong default for SaaS apps:

- Reliable transactions
- Good JSON support
- Strict types
- Strong indexing

Laravel `.env` example:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=saas_lab
DB_USERNAME=postgres
DB_PASSWORD=secret
```

Useful PostgreSQL habits:

- Prefer `boolean` over `tinyint`
- Use `jsonb` later if you query inside JSON often
- Add indexes for `WHERE tenant_id = ? AND status = ?` style filters

## 7. Seeders

```bash
php artisan make:seeder CategorySeeder --no-interaction
```

```php
<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

final class CategorySeeder extends Seeder
{
    public function run(): void
    {
        Category::query()->insert([
            ['name' => 'Electronics', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Home', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
```

```bash
php artisan db:seed --class=CategorySeeder
```

For local development, factories are usually better than giant seed arrays.

## 8. Transactions

If two writes must succeed together, wrap them:

```php
<?php

declare(strict_types=1);

use App\Models\Product;
use Illuminate\Support\Facades\DB;

DB::transaction(function (): void {
    $product = Product::query()->create([
        'category_id' => 1,
        'sku' => 'ABC-200',
        'title' => 'Keyboard',
        'price' => 49.00,
        'quantity' => 4,
    ]);

    $product->images()->create([
        'url' => 'https://example.com/keyboard.jpg',
    ]);
});
```

If the image insert fails, the product insert is rolled back.

## Common mistakes

1. Storing money as float
2. Missing foreign keys
3. Missing indexes on filter columns
4. Changing a column and forgetting existing attributes
5. Editing old migrations after they already ran on shared databases — create a new migration instead

## Practice

1. Create migrations for `categories`, `products`, `marketplaces`, and `marketplace_products`.
2. Add foreign keys, unique SKU, and a status index.
3. Run migrations on a fresh database.
4. Insert a product and a marketplace listing inside a transaction.
5. Roll back one step and migrate again to prove `down()` works.

## Recap

- Migrations are the history of your schema.
- Use decimals for money, foreign keys for relations, and indexes for filters.
- Pivot tables need a unique pair when duplicates are invalid.
- Transactions keep multi-step writes consistent.

## Module 1 lab

Build a small product CRUD app:

- Category and Product models
- Migrations and factories
- Named routes and a controller
- List, create, and show pages
- Pagination and eager-loaded categories

## Next

Lesson 6: Authentication, roles, and permissions.
