# Lesson 20: Testing, Livewire Tests, and Debugging

**Module:** 6 — Production Quality  
**Level:** Intermediate to Advanced  
**Time:** 90–120 minutes

## Goal

Write PHPUnit feature tests for the flows that can leak data, lose money, or break imports, and debug failures with a clear process.

## Why this lesson matters

Manual clicking cannot prove tenant isolation, validation, or job retries. Tests can. Debugging is faster when you know where to look.

> **Companion app:** This course app uses PHPUnit class tests in `tests/Feature`. Many Laravel teams use Pest (`it()` / `expect()`). The ideas are the same: arrange data, act, assert, and keep the test.

## 1. Create a PHPUnit test

```bash
php artisan make:test ProductManagementTest --phpunit --no-interaction
```

```php
<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_a_product_for_an_authenticated_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('products.store'), [
                'sku' => 'ABC-100',
                'title' => 'Wireless Mouse',
                'price' => 24.99,
                'quantity' => 5,
            ])
            ->assertRedirect(route('products.index'));

        $this->assertTrue(Product::query()->where('sku', 'ABC-100')->exists());
    }
}
```

Run it:

```bash
php artisan test tests/Feature/ProductManagementTest.php
php artisan test --filter=test_creates_a_product_for_an_authenticated_user
```

## 2. Test the unhappy paths

Happy path only is not enough.

```php
<?php

public function test_rejects_a_product_without_a_sku(): void
{
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('products.store'), [
            'title' => 'Wireless Mouse',
            'price' => 24.99,
            'quantity' => 5,
        ])
        ->assertSessionHasErrors('sku');
}

public function test_forbids_guests_from_creating_products(): void
{
    $this->post(route('products.store'), [
        'sku' => 'ABC-100',
        'title' => 'Wireless Mouse',
        'price' => 24.99,
        'quantity' => 5,
    ])->assertRedirect(route('login'));
}
```

Use specific assertions: `assertForbidden()`, `assertNotFound()`, `assertRedirect()`.

## 3. Tenant isolation test

```php
<?php

use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;

public function test_hides_products_that_belong_to_another_tenant(): void
{
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $userA = User::factory()->create(['tenant_id' => $tenantA->id]);

    $foreignProduct = Product::factory()->create([
        'tenant_id' => $tenantB->id,
        'sku' => 'B-1',
    ]);

    $this->actingAs($userA)
        ->get(route('products.show', $foreignProduct))
        ->assertNotFound();
}
```

This is a required test in any multi-tenant app.

## 4. Livewire and Volt tests

```php
<?php

use App\Models\Product;
use App\Models\User;
use Livewire\Volt\Volt;

public function test_searches_products_on_the_index_page(): void
{
    $user = User::factory()->create();

    Product::factory()->create([
        'tenant_id' => $user->tenant_id,
        'title' => 'Wireless Mouse',
    ]);

    Product::factory()->create([
        'tenant_id' => $user->tenant_id,
        'title' => 'Keyboard',
    ]);

    Volt::test('pages.products.index')
        ->actingAs($user)
        ->set('search', 'Mouse')
        ->assertSee('Wireless Mouse')
        ->assertDontSee('Keyboard');
}
```

Also assert validation:

```php
<?php

Volt::test('pages.products.create')
    ->actingAs($user)
    ->set('form.sku', '')
    ->call('save')
    ->assertHasErrors(['form.sku']);
```

## 5. Fakes for jobs, HTTP, and storage

```php
<?php

use App\Jobs\PublishListingJob;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

public function test_queues_a_publish_job(): void
{
    Bus::fake();

    PublishListingJob::dispatch(1, 10);

    Bus::assertDispatched(PublishListingJob::class);
}

public function test_sends_a_listing_payload(): void
{
    Http::fake([
        'api.example.com/*' => Http::response(['id' => 'LST-1'], 200),
    ]);

    // call the client...

    Http::assertSentCount(1);
}

public function test_stores_an_uploaded_csv(): void
{
    Storage::fake('local');

    // upload...

    Storage::disk('local')->assertExists('imports/products.csv');
}
```

Fakes keep tests fast and offline.

## 6. Factories and RefreshDatabase

```php
<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

final class ProductManagementTest extends TestCase
{
    use RefreshDatabase;
}
```

Create only the records the test needs. Use factory states:

```php
<?php

Product::factory()->blocked()->create();
```

In this course app, `ProductFactory` keeps `category_id` on the same tenant as `tenant_id`, and `blocked()` marks the product blocked.

## 7. Debugging process

When something fails:

1. Read the error message and stack trace.
2. Reproduce it with the smallest input.
3. Check route, middleware, tenant context, and validation.
4. Inspect the query or HTTP payload.
5. Write a failing test.
6. Fix the code.
7. Keep the test.

Useful commands:

```bash
php artisan test --filter=tenant
php artisan route:list
php artisan queue:failed
php artisan pail
```

In the browser, check the network tab for 419, 403, 422, and 500 responses.

## 8. What to test first

Priority list for this course app:

1. Tenant isolation
2. Auth and permissions
3. Product validation
4. CSV import success and row errors
5. Block rules and pricing
6. Queue dispatch
7. Listing failure and retry
8. Livewire search and save

Open `tests/Feature/CoursePagesTest.php`, `tests/Feature/CourseLabFlowsTest.php`, and `tests/Feature/VoltLabsTest.php` to see these ideas in this repo.

## Common mistakes

1. Testing only the happy path
2. Hitting real external APIs in tests
3. No tenant isolation test
4. Huge tests that set up the whole world
5. Deleting a failing test to make the suite green

## Practice

1. Write a feature test for product create.
2. Write a validation test and a guest test.
3. Write a tenant isolation test.
4. Write a Volt test for search.
5. Fake the queue and assert `PublishListingJob` is dispatched.
6. Run `php artisan test` in this course app and read one failing assertion if you break it on purpose.

## Recap

- Feature tests protect the flows that matter.
- Test isolation, authorization, and failure paths.
- Fake jobs, HTTP, and storage.
- Debug by reproducing, then lock the fix with a test.

## Module 6 lab

Add a focused test suite:

- Tenant A cannot open tenant B products
- Staff cannot delete products
- Invalid CSV rows stay in staging with errors
- Publish job stores a failed status
- Livewire product search returns the right rows

## Capstone

Build a mini multi-tenant product syndication app that uses every module:

- Tenants, users, roles
- Products, categories, settings
- CSV staging import on a queue
- Pricing and block rules
- One channel client with payload, status, and retry
- Feature tests for the critical paths

When the capstone works, you can read a production Laravel SaaS codebase and know where each piece belongs.
