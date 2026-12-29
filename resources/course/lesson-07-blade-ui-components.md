# Lesson 7: Blade Templates and Shared UI Components

**Module:** 2 — Auth, UI, and Interactivity  
**Level:** Beginner  
**Time:** 70–90 minutes

## Goal

Build pages with Blade layouts, components, and safe output, then extract repeated UI into reusable pieces.

## Why this lesson matters

Admin apps repeat the same tables, buttons, alerts, and navbars. If every page copies that HTML, one design change becomes 40 edits.

## 1. Blade basics

Blade files live in `resources/views` and end with `.blade.php`.

```blade
<h1>{{ $product->title }}</h1>
<p>Price: {{ number_format($product->price, 2) }}</p>
```

`{{ }}` escapes HTML. That protects you from XSS.

```blade
{{ '<script>alert(1)</script>' }}
```

This prints the text. It does not run the script.

Use `{!! !!}` only for trusted HTML you generated yourself.

## 2. Layouts

`resources/views/components/layouts/app.blade.php`:

```blade
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-900">
    <header class="border-b bg-white">
        <nav class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            <a href="{{ route('dashboard') }}" class="font-semibold">SaaS Lab</a>
            <div class="flex gap-4">
                <a href="{{ route('products.index') }}">Products</a>
                <a href="{{ route('settings') }}">Settings</a>
            </div>
        </nav>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-6">
        {{ $slot }}
    </main>
</body>
</html>
```

A page uses the layout:

```blade
<x-layouts.app title="Products">
    <h1 class="text-2xl font-semibold">Products</h1>
</x-layouts.app>
```

## 3. Control structures

```blade
@if ($products->isEmpty())
    <p>No products found.</p>
@else
    <ul class="grid gap-3">
        @foreach ($products as $product)
            <li wire:key="product-{{ $product->id }}">
                {{ $product->title }}
            </li>
        @endforeach
    </ul>
@endif
```

Other useful directives:

```blade
@auth
    <p>Welcome, {{ auth()->user()->name }}</p>
@endauth

@guest
    <a href="{{ route('login') }}">Log in</a>
@endguest

@csrf
@method('DELETE')
```

## 4. Components

Create a button component:

```bash
php artisan make:component PrimaryButton --no-interaction
```

`resources/views/components/primary-button.blade.php`:

```blade
<button {{ $attributes->merge(['class' => 'rounded bg-slate-900 px-4 py-2 text-white']) }}>
    {{ $slot }}
</button>
```

Use it:

```blade
<x-primary-button type="submit">
    Save product
</x-primary-button>
```

Class-based components can accept props:

```php
<?php

declare(strict_types=1);

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

final class Alert extends Component
{
    public function __construct(
        public string $type = 'info',
        public string $message = '',
    ) {}

    public function render(): View
    {
        return view('components.alert');
    }
}
```

```blade
<div @class([
    'rounded px-4 py-3',
    'bg-green-100 text-green-800' => $type === 'success',
    'bg-red-100 text-red-800' => $type === 'error',
])>
    {{ $message }}
</div>
```

```blade
<x-alert type="success" message="Product saved." />
```

## 5. Tailwind habits for this course

This course uses Tailwind CSS v3.

- Use `gap` in flex/grid layouts instead of random margins.
- Keep class lists readable.
- Support dark mode only if the rest of the app already does.

```blade
<div class="flex items-center justify-between gap-4">
    <h1 class="text-xl font-semibold">Products</h1>
    <x-primary-button>Add product</x-primary-button>
</div>
```

## 6. Forms

```blade
<form method="POST" action="{{ route('products.store') }}" class="grid gap-4">
    @csrf

    <label class="grid gap-1">
        <span>Title</span>
        <input
            type="text"
            name="title"
            value="{{ old('title') }}"
            class="rounded border px-3 py-2"
        >
        @error('title')
            <span class="text-sm text-red-600">{{ $message }}</span>
        @enderror
    </label>

    <x-primary-button type="submit">Save</x-primary-button>
</form>
```

`old('title')` restores the value after validation fails.

## 7. Includes vs components

Use a component when the piece has a clear API: button, alert, card, modal.  
Use an include for a one-off partial with no reuse plan.

Prefer components for navbars, tables, and form fields.

## Common mistakes

1. Echoing unescaped user input
2. Copying the same navbar into every view
3. Putting database queries in Blade
4. Forgetting `@csrf` and `@error`
5. Building a huge layout with no slots or components

## Practice

1. Create an app layout with nav and a content slot.
2. Build `products.index` using that layout.
3. Extract a `primary-button` and `alert` component.
4. Show an empty state when there are no products.
5. Add a create form that redisplays validation errors.

## Recap

- Blade escapes output by default.
- Layouts and components keep UI consistent.
- Forms need CSRF, old input, and error messages.
- Views display data. They do not own business logic.

## Next

Lesson 8: Livewire 3 and Volt single-file components.
