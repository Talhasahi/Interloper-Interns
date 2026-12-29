# Lesson 6: Authentication, Roles, and Permissions

**Module:** 2 — Auth, UI, and Interactivity  
**Level:** Beginner to Intermediate  
**Time:** 80–90 minutes

## Goal

Let users register and log in, then restrict pages and actions by role or permission.

## Why this lesson matters

A SaaS app is not one shared admin panel. Different people have different rights: owner, manager, staff. Authentication answers “who are you?” Authorization answers “what may you do?”

> **Project lab boundary:** The tenant switcher on this lesson stores a selected store in the session. It has no login, roles, or permissions. Use it to see tenant-separated catalogs, then practice auth in a real Laravel starter kit.

## 1. Authentication vs authorization

| Term | Question | Example |
| --- | --- | --- |
| Authentication | Who is this user? | Login with email and password |
| Authorization | Is this user allowed? | Only admins can delete products |

Laravel handles authentication. You still design authorization.

## 2. Starter kits

Laravel Breeze or the official starter kits give you login, registration, and password reset. For this course, any working auth scaffold is fine.

After login, the current user is:

```php
<?php

$user = auth()->user();
$userId = auth()->id();
$isLoggedIn = auth()->check();
```

Protect routes:

```php
<?php

use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn () => view('dashboard'))->name('dashboard');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', fn () => view('auth.login'))->name('login');
});
```

## 3. Passwords must be hashed

Never store plain passwords.

```php
<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Hash;

User::query()->create([
    'name' => 'Amina',
    'email' => 'amina@example.com',
    'password' => Hash::make('secret-password'),
]);
```

On the User model, cast password as hashed in modern Laravel:

```php
<?php

protected function casts(): array
{
    return [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];
}
```

Then you can assign a plain password and Laravel hashes it.

## 4. Simple roles

Start with a `role` column if the app is small:

```php
$table->string('role')->default('staff');
```

```php
<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

final class User extends Authenticatable
{
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isManager(): bool
    {
        return in_array($this->role, ['admin', 'manager'], true);
    }
}
```

Middleware:

```php
<?php

if (! $request->user()?->isAdmin()) {
    abort(403);
}
```

Blade:

```blade
@if (auth()->user()->isAdmin())
    <a href="{{ route('users.index') }}">Manage users</a>
@endif
```

Hiding a button is not security. The route and action must also check the role.

## 5. Permissions for larger apps

When roles are not enough, use permissions:

- `products.view`
- `products.update`
- `products.delete`
- `settings.manage`

A popular package is `spatie/laravel-permission`. The idea is the same even if you write it yourself:

```php
<?php

if (! $user->can('products.delete')) {
    abort(403);
}
```

```blade
@can('products.delete')
    <button>Delete</button>
@endcan
```

## 6. Gates and policies

A **policy** groups authorization for one model.

```bash
php artisan make:policy ProductPolicy --model=Product --no-interaction
```

```php
<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

final class ProductPolicy
{
    public function update(User $user, Product $product): bool
    {
        return $user->isManager();
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->isAdmin();
    }
}
```

Controller:

```php
<?php

public function destroy(Product $product): RedirectResponse
{
    $this->authorize('delete', $product);

    $product->delete();

    return redirect()->route('products.index');
}
```

If the user is not allowed, Laravel returns 403.

## 7. Login throttling

Protect login from brute force. Laravel already includes rate limiting in starter kits. The idea:

```php
<?php

use Illuminate\Support\Facades\RateLimiter;

$key = 'login:' . request()->ip();

if (RateLimiter::tooManyAttempts($key, 5)) {
    abort(429, 'Too many login attempts.');
}

RateLimiter::hit($key, 60);
```

## Common mistakes

1. Storing plain-text passwords
2. Checking roles only in Blade
3. Using one shared admin account
4. Returning 404 for unauthorized users when 403 is clearer, or the reverse without a reason
5. Forgetting logout and session invalidation

## Practice

1. Add login to `saas-lab`.
2. Add a `role` column: `admin`, `manager`, `staff`.
3. Create two users with different roles.
4. Allow only admins to open `/admin/users`.
5. Add a `ProductPolicy` and block staff from deleting products.

## Recap

- Authentication identifies the user.
- Authorization decides what the user can do.
- Hash passwords.
- Enforce permissions on the server, not only in the UI.
- Policies keep model rules in one place.

## Next

Lesson 7: Blade templates and shared UI components.
