<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public string $sku = '';
    public string $title = '';
    public string $price = '';
    public string $quantity = '1';
    public ?int $categoryId = null;
    public string $status = '';

    #[On('tenant-changed')]
    public function refreshTenant(): void
    {
        $this->reset(['sku', 'title', 'price', 'categoryId', 'status']);
        $this->resetValidation();
    }

    public function save(): void
    {
        $tenantId = (int) session('tenant_id');

        $validated = $this->validate([
            'sku' => ['required', 'string', 'max:50', Rule::unique('products', 'sku')->where('tenant_id', $tenantId)],
            'title' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'quantity' => ['required', 'integer', 'min:0'],
            'categoryId' => ['required', Rule::exists('categories', 'id')->where('tenant_id', $tenantId)],
        ]);

        Product::query()->create([
            'tenant_id' => $tenantId,
            'category_id' => $validated['categoryId'],
            'sku' => strtoupper($validated['sku']),
            'title' => $validated['title'],
            'cost' => $validated['price'],
            'price' => $validated['price'],
            'quantity' => $validated['quantity'],
        ]);

        $this->reset(['sku', 'title', 'price']);
        $this->status = 'Product saved for the current tenant.';
        $this->dispatch('catalog-changed');
    }

    public function with(): array
    {
        return [
            'categories' => Category::query()->where('tenant_id', session('tenant_id'))->orderBy('name')->get(),
        ];
    }
};
?>

<form wire:submit="save" class="grid gap-3">
    <input wire:model="sku" placeholder="SKU" class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
    @error('sku') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror

    <input wire:model="title" placeholder="Title" class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
    @error('title') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror

    <input wire:model="price" placeholder="Price" class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
    @error('price') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror

    <input wire:model="quantity" placeholder="Quantity" class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
    @error('quantity') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror

    <select wire:model="categoryId" class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
        <option value="">Choose category</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}">{{ $category->name }}</option>
        @endforeach
    </select>
    @error('categoryId') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror

    <button class="rounded-lg bg-sky-500 px-3 py-2 text-sm font-semibold text-white">Save product</button>
    @if ($status !== '')
        <p class="text-sm text-emerald-300">{{ $status }}</p>
    @endif
</form>
