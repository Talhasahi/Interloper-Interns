# Lesson 10: Form Validation and Authorization

**Module:** 3 — Multi-Tenant SaaS Core  
**Level:** Intermediate  
**Time:** 80–90 minutes

## Goal

Validate incoming data with clear rules and custom messages, then authorize the user before any write happens.

## Why this lesson matters

Users send bad data. Attackers send hostile data. Validation keeps the database clean. Authorization keeps the wrong user from changing records they can see.

> **Project lab boundary:** The validation form on this lesson checks SKU, title, price, quantity, and tenant category. It does not log a user in or run a policy. Read the authorization sections, then apply them in an app that has users.

## 1. Never trust request input

```php
<?php

$title = $request->input('title'); // unknown until validated
```

Validate first, then use the validated array.

## 2. Controller validation

```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ProductController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:50'],
            'price' => ['required', 'numeric', 'min:0'],
            'quantity' => ['required', 'integer', 'min:0'],
        ]);

        Product::query()->create($validated);

        return redirect()->route('products.index');
    }
}
```

For real apps, prefer a Form Request.

## 3. Form Request

```bash
php artisan make:request StoreProductRequest --no-interaction
```

```php
<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Product::class) ?? false;
    }

    public function rules(): array
    {
        $tenantId = $this->user()->tenant_id;

        return [
            'title' => ['required', 'string', 'max:255'],
            'sku' => [
                'required',
                'string',
                'max:50',
                Rule::unique('products', 'sku')->where('tenant_id', $tenantId),
            ],
            'price' => ['required', 'numeric', 'min:0'],
            'quantity' => ['required', 'integer', 'min:0'],
            'category_id' => [
                'required',
                Rule::exists('categories', 'id')->where('tenant_id', $tenantId),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'sku.unique' => 'This SKU already exists in your catalog.',
            'category_id.exists' => 'Choose a category from your account.',
        ];
    }
}
```

Controller:

```php
<?php

public function store(StoreProductRequest $request): RedirectResponse
{
    Product::query()->create($request->validated());

    return redirect()
        ->route('products.index')
        ->with('status', 'Product created.');
}
```

Notice the tenant-aware unique and exists rules. Without them, validation can leak or collide across tenants.

## 4. Livewire validation

```php
<?php

$validated = $this->validate([
    'form.title' => ['required', 'string', 'max:255'],
    'form.price' => ['required', 'numeric', 'min:0'],
]);
```

Keep rules close to the action. For large forms, extract a dedicated validator or form object.

## 5. Authorization after validation

Validation says the data is well formed. Authorization says this user may perform this action on this record.

```php
<?php

public function update(UpdateProductRequest $request, Product $product): RedirectResponse
{
    $this->authorize('update', $product);

    $product->update($request->validated());

    return redirect()->route('products.show', $product);
}
```

Order that works well:

1. Authenticate
2. Resolve the tenant-scoped model
3. Authorize
4. Validate
5. Write

Form Requests can do authorize + validate together.

## 6. Useful rules

```php
'title' => ['required', 'string', 'max:255'],
'email' => ['required', 'email'],
'status' => ['required', Rule::in(['draft', 'pending', 'live'])],
'price' => ['nullable', 'numeric', 'min:0'],
'images' => ['array', 'max:8'],
'images.*' => ['url'],
'published_at' => ['nullable', 'date', 'after:today'],
```

For enums:

```php
use App\Enums\ListingStatus;
use Illuminate\Validation\Rule;

'status' => ['required', Rule::enum(ListingStatus::class)],
```

## 7. Show errors in the UI

Blade:

```blade
@error('title')
    <p class="text-sm text-red-600">{{ $message }}</p>
@enderror
```

Livewire:

```blade
@error('form.title')
    <p class="text-sm text-red-600">{{ $message }}</p>
@enderror
```

## Common mistakes

1. Using `$request->all()` in `create()` or `update()`
2. Unique rules that ignore `tenant_id`
3. Validating but not authorizing
4. Custom messages that hide the real field name from the user
5. Trusting JavaScript validation alone

## Practice

1. Create `StoreProductRequest` and `UpdateProductRequest`.
2. Make SKU unique per tenant.
3. Reject a `category_id` from another tenant.
4. Add custom error messages.
5. Write a feature test for invalid input and for a forbidden user.

## Recap

- Validate every write.
- Use Form Requests for HTTP controllers.
- Scope unique and exists rules by tenant.
- Authorize the user and the record, not only the form fields.

## Module 3 lab

Add tenancy to the admin app:

- Tenant login context
- Scoped products
- Tenant-aware validation
- Policies for update and delete
- A test proving tenant A cannot read tenant B data

## Next

Lesson 11: File uploads, CSV import, and data pipelines.
