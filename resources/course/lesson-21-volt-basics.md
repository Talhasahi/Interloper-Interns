# Lesson 21: Laravel Volt Basics

**Module:** 7 — Laravel Volt  
**Level:** Intermediate  
**Time:** 60–80 minutes

## Goal

Understand what Volt is, how a single-file component works, and how to create one with Artisan.

## Why this lesson matters

Many Laravel admin apps, including large marketplace dashboards, keep page logic and Blade in one Volt file. If you can read that file, you can follow the whole page: state, actions, and HTML.

## 1. Livewire and Volt

Livewire keeps state on the server and updates the page with small requests.

Volt is a Livewire API that lets the PHP class and the Blade template live in **one file**.

```text
resources/views/livewire/labs/volt-counter.blade.php
```

That one file is the component.

## 2. Create a Volt component

```bash
php artisan make:volt labs.volt-counter --class --no-interaction
```

`--class` creates the class-based style used by most production Volt pages.

A class-based Volt file has two parts:

1. PHP at the top
2. Blade at the bottom

```blade
<?php

use Livewire\Volt\Component;

new class extends Component {
    public int $count = 0;

    public function increment(): void
    {
        $this->count++;
    }
}; ?>

<div>
    <p>Count: {{ $count }}</p>
    <button type="button" wire:click="increment">+</button>
</div>
```

The PHP class ends with `}; ?>`. After that, everything is Blade.

## 3. Render it on a page

```blade
<livewire:labs.volt-counter />
```

The name comes from the file path:

| File | Component name |
| --- | --- |
| `livewire/labs/volt-counter.blade.php` | `labs.volt-counter` |
| `livewire/pages/volt-lab.blade.php` | `pages.volt-lab` |

## 4. State lives on the server

`public int $count = 0;` is component state.

When you click `+`, Livewire sends a request, runs `increment()`, and patches the HTML. You do not write a separate JavaScript counter.

Rules:

- Public properties are state.
- Public methods are actions.
- The Blade view reads `$count` and calls `wire:click`.

## 5. One root element

A Volt component needs a single root element:

```blade
<div>
    <p>Count: {{ $count }}</p>
    <button type="button" wire:click="increment">+</button>
</div>
```

This is invalid:

```blade
<p>Count: {{ $count }}</p>
<button type="button" wire:click="increment">+</button>
```

## 6. Where Volt files are mounted

Volt only finds files in mounted folders. This course mounts:

```php
Volt::mount([
    resource_path('views/livewire'),
    resource_path('views/pages'),
]);
```

If a component “does not exist,” check the folder and the dotted name first.

## Common mistakes

1. Creating a functional component when the app uses class-based Volt
2. Forgetting `}; ?>` between PHP and Blade
3. Using two root elements
4. Putting the file outside a mounted Volt folder
5. Treating Volt as a JavaScript framework

## Practice

1. Open `resources/views/livewire/labs/volt-counter.blade.php`.
2. Click `+` in the lab on this page.
3. Refresh the browser. The count resets because this demo keeps state in the component, not the database.
4. Change the button label and reload the lesson.

## Recap

- Volt is Livewire in one file.
- Class-based Volt is the usual production style.
- Public properties are state. Public methods are actions.
- The component name follows the file path.

## Next

Lesson 22: Class-based Volt pages and computed data.
