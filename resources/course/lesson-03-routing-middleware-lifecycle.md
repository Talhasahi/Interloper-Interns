# Lesson 3: Routing, Middleware, and Request Lifecycle

**Module:** 1 — Foundations  
**Level:** Beginner  
**Time:** 70–90 minutes

## Goal

Understand how a browser request travels through Laravel, how routes map URLs to code, and how middleware protects or shapes that request.

## Why this lesson matters

Every page, form, API call, and Livewire update is an HTTP request. If routing or middleware is wrong, the rest of the app never runs.

## 1. Request lifecycle

A typical web request:

1. Browser hits a URL.
2. `public/index.php` boots Laravel.
3. Global middleware runs.
4. Router matches a route.
5. Route middleware runs.
6. Controller or closure runs.
7. Response goes back through middleware.
8. Browser receives HTML, JSON, or a redirect.

If a route is missing, Laravel returns 404. If middleware rejects the user, Laravel returns 401, 403, or a login redirect.

## 2. Basic routes

`routes/web.php`:

```php
<?php

use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/products', [ProductController::class, 'index'])
    ->name('products.index');

Route::get('/products/{product}', [ProductController::class, 'show'])
    ->name('products.show');

Route::post('/products', [ProductController::class, 'store'])
    ->name('products.store');
```

HTTP verbs:

| Verb | Use |
| --- | --- |
| GET | Read a page or resource |
| POST | Create something |
| PUT / PATCH | Update something |
| DELETE | Remove something |

Always name important routes. Then generate URLs with `route()`:

```php
<?php

$url = route('products.show', ['product' => 15]);
```

In Blade:

```blade
<a href="{{ route('products.index') }}">Products</a>
```

## 3. Route parameters and model binding

```php
<?php

use App\Http\Controllers\ProductController;
use App\Models\Product;
use Illuminate\Support\Facades\Route;

Route::get('/products/{product}', [ProductController::class, 'show']);
```

```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\View\View;

final class ProductController extends Controller
{
    public function show(Product $product): View
    {
        return view('products.show', [
            'product' => $product,
        ]);
    }
}
```

Laravel finds the `Product` by ID. If it does not exist, the user gets 404. This is called route model binding.

## 4. Route groups

Group routes that share a prefix, middleware, or name:

```php
<?php

use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/products', [ProductController::class, 'index'])
        ->name('products.index');
});
```

This creates:

- URL: `/admin/products`
- Name: `admin.products.index`
- Protection: user must be logged in

## 5. Middleware

Middleware is a filter around a request.

Create one:

```bash
php artisan make:middleware EnsureUserIsAdmin --no-interaction
```

`app/Http/Middleware/EnsureUserIsAdmin.php`:

```php
<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $user->role !== 'admin') {
            abort(403, 'Admins only.');
        }

        return $next($request);
    }
}
```

Register an alias in `bootstrap/app.php`:

```php
<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();
```

Use it:

```php
<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/admin', fn () => 'Admin dashboard');
});
```

## 6. CSRF protection

Web forms must include a CSRF token. Laravel checks it on POST, PUT, PATCH, and DELETE.

```blade
<form method="POST" action="{{ route('products.store') }}">
    @csrf
    <input type="text" name="title">
    <button type="submit">Save</button>
</form>
```

If you forget `@csrf`, Laravel returns **419 Page Expired**.

## 7. Redirects and flash messages

After a successful form submit, redirect. Do not re-render the form as the POST response.

```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ProductController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        // Save product...

        return redirect()
            ->route('products.index')
            ->with('status', 'Product saved.');
    }
}
```

```blade
@if (session('status'))
    <p>{{ session('status') }}</p>
@endif
```

## 8. Inspect routes

```bash
php artisan route:list
php artisan route:list --name=products
```

This is the fastest way to debug “why is this URL 404?”

## Common mistakes

1. Using GET for actions that change data
2. Forgetting `@csrf`
3. Hardcoding URLs instead of `route()`
4. Putting authorization only in the UI, not in middleware or policies
5. Creating unnamed routes for pages you will link to later

## Practice

1. Create `ProductController` with `index`, `show`, and `store`.
2. Add named routes for those actions.
3. Protect `store` with `auth` middleware. You can fake this for now by applying the middleware and visiting the page logged out.
4. Add an `admin` middleware and protect `/admin`.
5. Run `php artisan route:list` and confirm names and middleware.

## Recap

- Routes map HTTP requests to code.
- Named routes keep URLs maintainable.
- Middleware filters requests before controllers run.
- CSRF protects state-changing web forms.
- Laravel 12 middleware aliases live in `bootstrap/app.php`.

## Next

Lesson 4: Eloquent models, relationships, and queries.
