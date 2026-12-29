# Lesson 8: Livewire and Volt Single-File Components

**Module:** 2 — Auth, UI, and Interactivity  
**Level:** Intermediate  
**Time:** 90–120 minutes

## Goal

Build interactive pages without writing a separate JavaScript app. Use Livewire and class-based Volt components.

> **Companion app:** The lessons follow Livewire 3 binding rules, which still apply here. This course app currently runs Livewire 4. If a generated file looks slightly different, keep the same ideas: server state, validation, and one root element.

## Why this lesson matters

Admin screens need search, filters, modals, and inline edits. Livewire keeps that state on the server and updates the page with small requests.

## 1. What Livewire is

Livewire is a full-stack framework for Laravel:

- State lives on the server.
- The UI reflects that state.
- Each interaction is a real HTTP request.
- You still validate and authorize on the server.

Volt lets PHP and Blade live in one file.

## 2. Create a Volt page

```bash
php artisan make:volt pages.products.index --no-interaction
```

A class-based Volt component:

```blade
<?php

use App\Models\Product;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function with(): array
    {
        return [
            'products' => Product::query()
                ->with('category')
                ->when($this->search !== '', function ($query): void {
                    $query->where('title', 'like', '%' . $this->search . '%');
                })
                ->latest()
                ->paginate(10),
        ];
    }
}; ?>

<div class="grid gap-4">
    <input
        type="search"
        wire:model.live.debounce.300ms="search"
        placeholder="Search products"
        class="rounded border px-3 py-2"
    >

    <div class="grid gap-2">
        @foreach ($products as $product)
            <div wire:key="product-{{ $product->id }}" class="rounded border bg-white p-3">
                <p class="font-medium">{{ $product->title }}</p>
                <p class="text-sm text-slate-600">{{ $product->category->name }}</p>
            </div>
        @endforeach
    </div>

    {{ $products->links() }}
</div>
```

Route it like any view, or use Volt routing depending on your app setup:

```php
<?php

use Livewire\Volt\Volt;

Volt::route('/products', 'pages.products.index')->name('products.index');
```

## 3. Livewire binding rules

In Livewire 3 and Livewire 4, `wire:model` is deferred by default. Use `wire:model.live` when the server should update immediately.

```blade
<input wire:model="title">
<input wire:model.live.debounce.300ms="search">
```

Useful directives:

| Directive | Use |
| --- | --- |
| `wire:click` | Call a method |
| `wire:submit` | Submit a form |
| `wire:loading` | Show a loading state |
| `wire:key` | Stable identity in loops |
| `wire:dirty` | Show unsaved changes |

## 4. Actions, validation, and loading

```blade
<?php

use App\Models\Product;
use Livewire\Volt\Component;

new class extends Component {
    public string $title = '';
    public string $sku = '';

    public function save(): void
    {
        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:50', 'unique:products,sku'],
        ]);

        Product::query()->create($validated + [
            'price' => 0,
            'quantity' => 0,
        ]);

        $this->reset(['title', 'sku']);
        session()->flash('status', 'Product created.');
    }
}; ?>

<form wire:submit="save" class="grid gap-3">
    <input wire:model="title" class="rounded border px-3 py-2">
    @error('title') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

    <input wire:model="sku" class="rounded border px-3 py-2">
    @error('sku') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

    <button type="submit" wire:loading.attr="disabled">
        <span wire:loading.remove>Save</span>
        <span wire:loading>Saving...</span>
    </button>
</form>
```

Always validate in the action. Browser checks are not enough.

## 5. One root element

A Livewire component needs a single root element:

```blade
<div>
    <h1>Products</h1>
    <p>Manage your catalog.</p>
</div>
```

This is invalid:

```blade
<h1>Products</h1>
<p>Manage your catalog.</p>
```

## 6. Events

Dispatch an event after a save:

```php
<?php

$this->dispatch('product-saved');
```

Listen in another component or in JavaScript:

```blade
<div x-on:product-saved.window="alert('Saved')">
```

Alpine is included with Livewire. Do not add Alpine separately.

## 7. Authorization still applies

```php
<?php

public function delete(int $productId): void
{
    $product = Product::query()->findOrFail($productId);

    $this->authorize('delete', $product);

    $product->delete();
}
```

A hidden button is not protection. The Livewire action is a public HTTP endpoint.

## Common mistakes

1. Forgetting `wire:key` in loops
2. Using `wire:model` and expecting live search
3. Skipping validation in Livewire actions
4. Returning multiple root elements
5. Trusting the UI to hide unauthorized actions

## Practice

1. Install Livewire and Volt if needed.
2. Build a products page with live search and pagination.
3. Add a create form with validation and a loading state.
4. Add a delete button that authorizes the action.
5. Confirm the page still works after refresh. Server state should be the source of truth.

## Recap

- Livewire keeps state on the server.
- Volt combines PHP and Blade in one file.
- Validate and authorize every action.
- Use `wire:model.live` for instant updates and `wire:key` in loops.

## Module 2 lab

Build an authenticated admin area:

- Login and logout
- Role-based access
- Shared layout and components
- Livewire product table with search, create, and delete

## Next

Lesson 9: Multi-tenant SaaS architecture.
