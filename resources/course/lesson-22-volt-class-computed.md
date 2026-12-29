# Lesson 22: Class-Based Volt Pages and Computed Data

**Module:** 7 — Laravel Volt  
**Level:** Intermediate  
**Time:** 70–90 minutes

## Goal

Build a class-based Volt component that loads database records, searches them, and exposes the result as computed data.

## Why this lesson matters

Admin pages are usually tables: search, filters, and rows from Eloquent. Class-based Volt keeps that query next to the table markup.

## 1. Class-based Volt shape

```blade
<?php

use App\Models\Product;
use Livewire\Attributes\Computed;
use Livewire\Volt\Component;

new class extends Component {
    public string $search = '';

    #[Computed]
    public function products()
    {
        return Product::query()
            ->where('tenant_id', session('tenant_id'))
            ->when($this->search !== '', function ($query): void {
                $query->where('title', 'like', '%'.$this->search.'%');
            })
            ->orderBy('title')
            ->get();
    }
}; ?>
```

`new class extends Component` is an anonymous class. It still has properties, methods, and attributes.

## 2. Computed properties

`#[Computed]` caches the method result for the current request.

In Blade, call it like a property:

```blade
@foreach ($this->products as $product)
    <p wire:key="volt-product-{{ $product->id }}">{{ $product->title }}</p>
@endforeach
```

Use `$this->products`, not `$products`, when the value comes from a computed method.

Computed data is useful when:

- the query depends on search or filters
- the same list is used more than once in the view
- you want the Blade file to stay readable

## 3. Live search

```blade
<input
    type="search"
    wire:model.live.debounce.300ms="search"
    placeholder="Search products"
>
```

- `wire:model` waits until the next action in Livewire 3.
- `wire:model.live` updates immediately.
- `debounce.300ms` waits until typing pauses.

Always keep the query scoped. In a multi-tenant app, filter by the current tenant.

## 4. wire:key in loops

```blade
@foreach ($this->products as $product)
    <div wire:key="volt-product-{{ $product->id }}">
        {{ $product->title }}
    </div>
@endforeach
```

Without `wire:key`, Livewire can mix up rows after a search.

## 5. Keep the component thin

A Volt page may call an Action or Service. It should not become a 1,000-line file if the work can live elsewhere.

Good split:

- Volt component: state, validation, calling an action, returning the view
- Action or Service: pricing, import, publish, block rules

## Common mistakes

1. Using `$products` in Blade when the data is `$this->products`
2. Forgetting tenant scope on the query
3. Missing `wire:key`
4. Running a heavy query in the Blade file instead of a computed method
5. Putting business rules only in the view

## Practice

1. Open `resources/views/livewire/labs/volt-catalog.blade.php`.
2. Search for `Mouse` in the lab.
3. Switch tenant on the Labs page, then search again.
4. Read the computed `products()` method and match it to the table.

## Recap

- Class-based Volt is an anonymous Livewire component in a Blade file.
- Computed methods keep queries out of the markup.
- Live search uses `wire:model.live`.
- Loops need `wire:key`.

## Next

Lesson 23: Volt routes, layouts, and full pages.
