# Lesson 24: Volt Forms, Validation, Loading, and Actions

**Module:** 7 — Laravel Volt  
**Level:** Intermediate to Advanced  
**Time:** 80–90 minutes

## Goal

Submit a Volt form, validate it on the server, show loading state, and save a record.

## Why this lesson matters

Volt pages are full of forms: login, product create, settings, block rules. The form is HTML. The safety checks stay in PHP.

## 1. Bind inputs

```blade
<input wire:model="sku" placeholder="SKU">
<input wire:model="title" placeholder="Title">
```

In Livewire 3, `wire:model` is deferred. The server receives the values when the form is submitted.

## 2. Submit an action

```blade
<form wire:submit="save">
    ...
    <button type="submit">Save product</button>
</form>
```

```php
public function save(): void
{
    $validated = $this->validate([
        'sku' => ['required', 'string', 'max:50'],
        'title' => ['required', 'string', 'max:255'],
        'price' => ['required', 'numeric', 'min:0'],
    ]);

    Product::query()->create($validated + [
        'tenant_id' => session('tenant_id'),
        'category_id' => $this->categoryId,
        'cost' => $validated['price'],
        'quantity' => 1,
    ]);
}
```

Always validate in the action. Browser checks are not enough.

## 3. Show errors

```blade
@error('sku')
    <p class="text-sm text-rose-400">{{ $message }}</p>
@enderror
```

If validation fails, Livewire redisplays the form with messages. Nothing is saved.

## 4. Loading states

```blade
<button type="submit" wire:loading.attr="disabled" wire:target="save">
    <span wire:loading.remove wire:target="save">Save product</span>
    <span wire:loading wire:target="save">Saving...</span>
</button>
```

`wire:target="save"` keeps the spinner tied to that action. Without a target, any request can trigger it.

## 5. Confirm dangerous actions

```blade
<button
    type="button"
    wire:click="delete({{ $product->id }})"
    wire:confirm="Delete this product?"
>
    Delete
</button>
```

The confirm dialog is only a convenience. The action must still authorize the user.

## 6. Reset and feedback

```php
$this->reset(['sku', 'title', 'price']);
$this->status = 'Product saved.';
```

After a successful save, clear the form and tell the user what happened.

## 7. Authorization still applies

A Volt action is a public HTTP endpoint. Check permission inside the method:

```php
public function delete(int $productId): void
{
    abort_unless(auth()->user()?->can('delete-products'), 403);

    Product::query()->findOrFail($productId)->delete();
}
```

Hiding a button is not security.

## Common mistakes

1. Saving `$this->sku` without validation
2. Forgetting `@error`
3. No loading state on a slow save
4. Using `wire:confirm` as the only protection
5. Trusting a hidden field for `tenant_id`

## Practice

1. Open the Volt product form lab.
2. Submit it empty and read the errors.
3. Save a valid product.
4. Search the Volt catalog and confirm the new row appears.

## Recap

- `wire:submit` calls a PHP action.
- Validate every write.
- Show errors and loading state.
- Authorize inside the action.

## Next

Lesson 25: Testing Volt components and reading a Volt codebase.
