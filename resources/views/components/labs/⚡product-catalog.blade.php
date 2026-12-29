<?php

use App\Models\Product;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public string $search = '';

    #[On('tenant-changed')]
    #[On('catalog-changed')]
    public function refreshCatalog(): void
    {
        // Re-render with the current tenant and latest products.
    }

    public function with(): array
    {
        $products = Product::query()
            ->with('category')
            ->where('tenant_id', session('tenant_id'))
            ->when($this->search !== '', function ($query): void {
                $query->where(function ($inner): void {
                    $inner->where('title', 'like', '%'.$this->search.'%')
                        ->orWhere('sku', 'like', '%'.$this->search.'%');
                });
            })
            ->orderBy('title')
            ->get();

        return [
            'products' => $products,
        ];
    }
};
?>

<div class="grid gap-3">
    <input
        type="search"
        wire:model.live.debounce.300ms="search"
        placeholder="Search title or SKU"
        class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
    >

    <div class="grid gap-2">
        @forelse ($products as $product)
            <div wire:key="product-{{ $product->id }}" class="rounded-lg border border-slate-800 bg-slate-950 px-3 py-2">
                <p class="font-medium text-white">{{ $product->title }}</p>
                <p class="text-xs text-slate-400">{{ $product->sku }} · {{ $product->category?->name }} · ${{ $product->price }} · qty {{ $product->quantity }}</p>
                @if ($product->is_blocked)
                    <p class="text-xs text-rose-400">Blocked: {{ $product->block_reason }}</p>
                @endif
            </div>
        @empty
            <p class="text-sm text-slate-400">No products for this tenant.</p>
        @endforelse
    </div>
</div>
