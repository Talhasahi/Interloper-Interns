# Lesson 9: Multi-Tenant SaaS Architecture

**Module:** 3 — Multi-Tenant SaaS Core  
**Level:** Intermediate  
**Time:** 90–120 minutes

## Goal

Isolate each customer’s data in a shared database using a tenant ID, global scopes, and tenant-aware jobs.

## Why this lesson matters

In a SaaS product, Company A must never see Company B’s products, settings, or API keys. One missing `where tenant_id = ?` is a data leak.

## 1. What multi-tenancy means

A **tenant** is a customer account: a company, store, or organization.

Common models:

| Model | How it works | Tradeoff |
| --- | --- | --- |
| Single database, tenant_id | Shared tables, filtered by tenant | Simple to operate, needs strict scoping |
| Database per tenant | Separate database for each customer | Strong isolation, harder to operate |
| Schema per tenant | Separate schema in one database | Middle ground |

This course uses **single database, multiple tenants**. It is the most common Laravel SaaS pattern.

> **Project lab boundary:** The tenant switcher in this course app stores the selected tenant ID in the session so you can observe query scoping. There is no login or per-user authorization in this demo. It demonstrates the shape of tenant-aware queries; it does not provide secure tenant isolation for real customers. In a real app, derive the tenant from the authenticated user's authorized membership, then enforce that scope on every read and write.

## 2. Core tables

```php
Schema::create('tenants', function (Blueprint $table): void {
    $table->id();
    $table->string('name');
    $table->string('status')->default('active');
    $table->timestamps();
});

Schema::table('users', function (Blueprint $table): void {
    $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
});

Schema::table('products', function (Blueprint $table): void {
    $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
    $table->index(['tenant_id', 'sku']);
});
```

Every tenant-owned table gets `tenant_id`.

## 3. Tenant context

The app must know the current tenant on every request.

```php
<?php

declare(strict_types=1);

namespace App\Support;

final class TenantContext
{
    public static function id(): ?int
    {
        if (session()->has('tenant_id')) {
            return (int) session('tenant_id');
        }

        if (app()->bound('tenant_id')) {
            return (int) app('tenant_id');
        }

        return auth()->user()?->tenant_id;
    }
}
```

After login, store the tenant:

```php
<?php

session(['tenant_id' => $user->tenant_id]);
```

## 4. Global scope

A global scope automatically filters queries.

```bash
php artisan make:scope TenantScope --no-interaction
```

```php
<?php

declare(strict_types=1);

namespace App\Models\Scopes;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

final class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $tenantId = TenantContext::id();

        if ($tenantId === null) {
            return;
        }

        $builder->where($model->getTable() . '.tenant_id', $tenantId);
    }
}
```

Apply it with a trait:

```php
<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Scopes\TenantScope;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;

trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model): void {
            if ($model->getAttribute('tenant_id') === null) {
                $model->setAttribute('tenant_id', TenantContext::id());
            }
        });
    }
}
```

```php
<?php

final class Product extends Model
{
    use BelongsToTenant;
}
```

Now `Product::query()->get()` returns only the current tenant’s products.

## 5. Never trust the browser for tenant ID

Bad:

```php
<?php

Product::query()->create([
    'tenant_id' => $request->input('tenant_id'),
    'title' => $request->string('title'),
]);
```

A user can change a hidden field. Set `tenant_id` from the server context.

## 6. Route model binding must stay scoped

If `Product` uses `TenantScope`, `/products/15` cannot load another tenant’s product. Laravel returns 404. That is the correct result.

Still authorize the action. Scoping is isolation. Policies are permission.

## 7. Jobs need tenant context too

Queue workers do not have the browser session. Pass the tenant ID into the job and restore it.

```php
<?php

declare(strict_types=1);

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class SyncProductsJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $tenantId,
    ) {}

    public function handle(): void
    {
        app()->instance('tenant_id', $this->tenantId);

        // Product queries are now scoped.
    }
}
```

If you forget this, a job may see all tenants or no tenant.

## 8. Testing isolation

```php
<?php

$tenantA = Tenant::factory()->create();
$tenantB = Tenant::factory()->create();

Product::factory()->create(['tenant_id' => $tenantA->id, 'sku' => 'A-1']);
Product::factory()->create(['tenant_id' => $tenantB->id, 'sku' => 'B-1']);

app()->instance('tenant_id', $tenantA->id);

expect(Product::query()->pluck('sku')->all())->toBe(['A-1']);
```

Write this test. It is one of the most important tests in a SaaS app.

## Common mistakes

1. Adding `tenant_id` to tables but forgetting the global scope
2. Taking tenant ID from request input
3. Running jobs without restoring tenant context
4. Using `withoutGlobalScope` casually
5. Forgetting tenant ID on unique indexes, so two tenants cannot share a SKU

SKU uniqueness is usually per tenant:

```php
$table->unique(['tenant_id', 'sku']);
```

## Practice

1. Create `tenants` and add `tenant_id` to users and products.
2. Add `TenantScope` and `BelongsToTenant`.
3. Log in as tenant A and confirm tenant B products are hidden.
4. Try to open tenant B’s product URL and confirm 404.
5. Write a feature test that proves isolation.

## Recap

- A tenant is a customer account.
- Shared-database tenancy needs `tenant_id` plus automatic scoping.
- Set tenant context on web requests and queue jobs.
- Unique rules and tests must be tenant-aware.

## Next

Lesson 10: Form validation and authorization.
