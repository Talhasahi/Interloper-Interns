# Lesson 2: Laravel 12 Application Structure

**Module:** 1 — Foundations  
**Level:** Beginner  
**Time:** 60–90 minutes

## Goal

Know where code lives in a Laravel 12 app, how a request becomes a response, and how to create files with Artisan.

> **Companion app:** This course app currently runs Laravel 13. The folder layout is the same as Laravel 12. If a generated file or command flag differs, trust the app you have open and keep the lesson ideas.

## Why this lesson matters

Laravel apps fail in two ways: wrong logic, or code in the wrong place. If you know the structure, you can find any feature quickly.

## 1. Create a practice app

```bash
composer create-project laravel/laravel saas-lab
cd saas-lab
php artisan serve
```

Open `http://127.0.0.1:8000`.

## 2. The folders you will use every day

```text
saas-lab/
├── app/
│   ├── Http/Controllers/     Request handlers
│   ├── Models/               Eloquent models
│   ├── Actions/              Single-purpose business tasks
│   └── Providers/            App bootstrapping
├── bootstrap/app.php         Middleware, routing, exceptions
├── config/                   Configuration files
├── database/
│   ├── migrations/           Schema changes
│   ├── factories/            Fake model data
│   └── seeders/              Seed data
├── resources/views/          Blade and Livewire views
├── routes/web.php            Browser routes
├── routes/console.php        Scheduled commands
├── tests/                    Feature and unit tests
└── .env                      Local secrets and environment
```

Laravel 12 is slim:

- There is no `app/Http/Kernel.php`.
- Middleware is registered in `bootstrap/app.php`.
- Console commands in `app/Console/Commands` are auto-discovered.

## 3. Environment and config

Secrets live in `.env`. Application code should read config, not `env()` directly.

`.env`:

```env
APP_NAME="SaaS Lab"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=sqlite
# This companion app uses SQLite. A PostgreSQL app would set DB_CONNECTION=pgsql
# plus host, port, database, username, and password.
```

`config/app.php` reads those values:

```php
<?php

return [
    'name' => env('APP_NAME', 'Laravel'),
    'debug' => (bool) env('APP_DEBUG', false),
];
```

In application code, do this:

```php
<?php

declare(strict_types=1);

$appName = config('app.name');
```

Do not do this in controllers, jobs, or models:

```php
<?php

$appName = env('APP_NAME'); // wrong outside config files
```

After changing config, clear the cache:

```bash
php artisan config:clear
```

## 4. Artisan is your file factory

Always create Laravel files with Artisan:

```bash
php artisan make:controller ProductController --no-interaction
php artisan make:model Product -mf --no-interaction
php artisan make:class Actions/CreateProductAction --no-interaction
php artisan make:test ProductTest --phpunit --no-interaction
```

Useful flags:

- `-m` migration
- `-f` factory
- `--phpunit` PHPUnit test
- `--no-interaction` no prompts

Many Laravel teams also use Pest (`--pest`). This companion app uses PHPUnit class tests.

List commands when unsure:

```bash
php artisan list
php artisan help make:model
```

## 5. A first controller and route

Create a controller:

```bash
php artisan make:controller WelcomeController --no-interaction
```

`app/Http/Controllers/WelcomeController.php`:

```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\View\View;

final class WelcomeController extends Controller
{
    public function __invoke(): View
    {
        return view('welcome-lab', [
            'appName' => config('app.name'),
        ]);
    }
}
```

`resources/views/welcome-lab.blade.php`:

```blade
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $appName }}</title>
</head>
<body>
    <h1>{{ $appName }}</h1>
    <p>Laravel 12 is running.</p>
</body>
</html>
```

`routes/web.php`:

```php
<?php

use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

Route::get('/lab', WelcomeController::class);
```

Visit `/lab`.

## 6. Service container in one picture

Laravel creates objects for you. If a class type-hints another class, Laravel injects it.

```php
<?php

declare(strict_types=1);

namespace App\Actions;

final class GreetingAction
{
    public function handle(string $name): string
    {
        return "Hello, {$name}";
    }
}
```

```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\GreetingAction;
use Illuminate\Http\Response;

final class GreetingController extends Controller
{
    public function __construct(
        private GreetingAction $greeting,
    ) {}

    public function __invoke(string $name): Response
    {
        return response($this->greeting->handle($name));
    }
}
```

You rarely call `new GreetingAction()`. Laravel resolves it.

## 7. Naming conventions used in this course

| Thing | Convention | Example |
| --- | --- | --- |
| Class | StudlyCase | `ProductController` |
| Method | camelCase | `storeProduct` |
| Variable | camelCase | `$productTitle` |
| Table | snake_case plural | `marketplace_products` |
| Column | snake_case | `tenant_id` |
| Route name | dotted | `products.index` |
| Blade view | kebab or dotted | `products.index` |

## Common mistakes

1. Editing `vendor/` files
2. Calling `env()` outside config
3. Putting business logic in `routes/web.php`
4. Creating classes by hand instead of Artisan
5. Forgetting `php artisan serve` is only the web server, not queues or Vite

## Practice

1. Create `saas-lab` if you have not already.
2. Add a `/health` route that returns JSON: `{"status":"ok"}`.
3. Add a `StatusController` and move that route to the controller.
4. Read `APP_NAME` through `config('app.name')` and include it in the JSON.

Expected response:

```json
{
  "status": "ok",
  "app": "SaaS Lab"
}
```

## Recap

- Laravel 12 keeps bootstrap in `bootstrap/app.php`.
- Config is the public API of `.env`.
- Artisan creates files in the right place.
- Controllers stay thin. Real work belongs in dedicated classes.

## Next

Lesson 3: Routing, middleware, and request lifecycle.
