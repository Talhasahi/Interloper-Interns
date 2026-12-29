# Lesson 23: Volt Routes, Layouts, and Full Pages

**Module:** 7 — Laravel Volt  
**Level:** Intermediate  
**Time:** 70–90 minutes

## Goal

Turn a Volt component into a full page with a route, layout, and title.

## Why this lesson matters

Most Volt apps do not embed every screen inside another Blade file. Each admin page is a Volt route: `/products`, `/vendors`, `/settings`.

## 1. A Volt page route

```php
<?php

use Livewire\Volt\Volt;

Volt::route('/volt-lab', 'pages.volt-lab')->name('volt-lab');
```

`pages.volt-lab` maps to:

```text
resources/views/livewire/pages/volt-lab.blade.php
```

Visit `/volt-lab`. Laravel renders that Volt component as the page.

## 2. Layout and title

A full page needs a layout. Use Livewire attributes:

```blade
<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new
#[Layout('layouts.volt-lab')]
#[Title('Volt Lab')]
class extends Component {
    //
}; ?>
```

The layout must print the page content:

```blade
<!DOCTYPE html>
<html lang="en">
<head>
    <title>{{ $title ?? 'Volt Lab' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body>
    {{ $slot }}
    @livewireScripts
</body>
</html>
```

`$slot` is the Volt component HTML. `$title` comes from `#[Title]`.

## 3. Nested page folders

Volt names follow folders:

```php
Volt::route('/products', 'pages.products.index');
```

File:

```text
resources/views/livewire/pages/products/index.blade.php
```

This is how large apps group product, settings, and auth pages.

## 4. Route parameters

```php
Volt::route('/products/{product}', 'pages.products.show');
```

```php
public int $product;

public function mount(int $product): void
{
    $this->product = $product;
}
```

`mount()` runs once when the page loads. Use it for route parameters and permission checks.

## 5. Named routes and links

```blade
<a href="{{ route('volt-lab') }}">Open Volt lab</a>
```

Prefer named routes over hardcoded URLs.

## 6. Embedded component vs full page

| Use | How |
| --- | --- |
| Small widget on a lesson page | `<livewire:labs.volt-counter />` |
| Full screen | `Volt::route(...)` plus a layout |

Both are Volt. The difference is routing and layout.

## Common mistakes

1. Creating a Volt page but forgetting `Volt::route`
2. Using a layout that does not print `$slot`
3. Forgetting `@livewireStyles` and `@livewireScripts`
4. Putting route parameters only in Blade, not in `mount()`
5. Mounting the wrong folder so the page name cannot be resolved

## Practice

1. Open `/volt-lab`.
2. Confirm the page uses `pages.volt-lab` and `layouts.volt-lab`.
3. Read the `Volt::route` line in `routes/web.php`.
4. Change the page title attribute and reload.

## Recap

- `Volt::route` turns a component into a page.
- Layout and title are component attributes.
- Folder names become dotted component names.
- `mount()` receives route parameters.

## Next

Lesson 24: Volt forms, validation, loading, and actions.
