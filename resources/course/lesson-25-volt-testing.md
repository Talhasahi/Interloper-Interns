# Lesson 25: Testing Volt Components and Reading a Volt Codebase

**Module:** 7 — Laravel Volt  
**Level:** Advanced  
**Time:** 70–90 minutes

## Goal

Test a Volt page with Livewire’s test helpers, and learn how to read an unfamiliar Volt screen quickly.

## Why this lesson matters

Volt pages fail in the same ways as any Livewire page: bad validation, missing tenant scope, broken search. A small test catches that before a user does.

## 1. Test a Volt component

```php
<?php

declare(strict_types=1);

namespace Tests\Feature;

use Livewire\Volt\Volt;
use Tests\TestCase;

final class VoltCounterTest extends TestCase
{
    public function test_increments_the_counter(): void
    {
        Volt::test('labs.volt-counter')
            ->assertSee('Count: 0')
            ->call('increment')
            ->assertSee('Count: 1');
    }
}
```

`Volt::test()` mounts the component by its dotted name.

## 2. Test search and forms

```php
<?php

use App\Models\Product;
use App\Models\Tenant;
use Livewire\Volt\Volt;

public function test_searches_the_volt_catalog(): void
{
    $tenant = Tenant::factory()->create();
    session(['tenant_id' => $tenant->id]);

    Product::factory()->create([
        'tenant_id' => $tenant->id,
        'title' => 'Wireless Mouse',
    ]);

    Volt::test('labs.volt-catalog')
        ->set('search', 'Mouse')
        ->assertSee('Wireless Mouse');
}
```

Form test:

```php
<?php

public function test_volt_product_form_requires_a_sku(): void
{
    Volt::test('labs.volt-product-form')
        ->set('sku', '')
        ->call('save')
        ->assertHasErrors(['sku']);
}
```

## 3. Test a Volt route

```php
<?php

public function test_volt_lab_page_loads(): void
{
    $this->get('/volt-lab')
        ->assertOk()
        ->assertSee('Volt lab');
}
```

This proves the route, layout, and component all load.

## 4. How to read a Volt page

When you open a new Volt file, read it in this order:

1. **Attributes:** layout, title, URL state
2. **Properties:** search, filters, form fields
3. **mount():** route parameters and permission checks
4. **Computed methods:** the queries
5. **Actions:** save, delete, sync, publish
6. **Blade:** inputs, buttons, loops, errors

That order matches how the page runs.

## 5. Common Volt page patterns

You will keep seeing:

- `wire:model.live.debounce.300ms` for search
- `wire:click` for row actions
- `wire:loading` on buttons
- `wire:key` in tables
- `#[Computed]` for lists
- `#[Url]` for filters that should survive refresh
- `wire:confirm` before delete

If a page feels large, find the action first. The action tells you what the page can change.

## 6. Debugging checklist

1. Does `Volt::route` or `<livewire:...>` use the correct dotted name?
2. Is the file in a mounted folder?
3. Is there one root element?
4. Did validation fail and hide the error in the UI?
5. Is the query missing a tenant or permission scope?
6. Did you run `php artisan view:clear` after a stubborn Blade change?

## Common mistakes

1. Testing only the happy path
2. Forgetting to seed tenant data in the test
3. Asserting HTML that the computed query never returns
4. Reading Blade first and missing the action
5. Changing a Volt file and debugging a cached compiled view

## Practice

1. Open `tests/Feature/VoltLabsTest.php`.
2. Run `php artisan test --filter=VoltLabsTest`.
3. Break the counter assertion, run the test, then fix it.
4. Open `/volt-lab` and trace one action from button to PHP method.

## Recap

- `Volt::test()` checks state, actions, and HTML.
- Test validation and search, not only page load.
- Read a Volt file from attributes to actions to Blade.
- Most admin Volt pages are search, table, form, and permission checks.

## Capstone add-on

Add one new Volt page to this course app:

- a route
- a layout
- a search table or form
- validation
- one feature test

When that page works, you can open a production Volt codebase and know where to start.
