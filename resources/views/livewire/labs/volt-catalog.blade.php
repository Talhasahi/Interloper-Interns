<?php

use App\Models\Product;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Volt\Component;

new class extends Component {
    public string $search = '';

    #[On('tenant-changed')]
    #[On('catalog-changed')]
    public function refreshCatalog(): void
    {
        unset($this->products);
    }

    #[Computed]
    public function products()
    {
        return Product::query()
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
    }
}; ?>

<div class="grid gap-3">
    <input
        type="search"
        wire:model.live.debounce.300ms="search"
        placeholder="Search Volt catalog"
        class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
    >

    <div class="grid gap-2">
        @forelse ($this->products as $product)
            <div wire:key="volt-product-{{ $product->id }}" class="rounded-lg border border-slate-800 bg-slate-950 px-3 py-2">
                <p class="font-medium text-white">{{ $product->title }}</p>
                <p class="text-xs text-slate-400">{{ $product->sku }} · {{ $product->category?->name }} · ${{ $product->price }}</p>
            </div>
        @empty
            <p class="text-sm text-slate-400">No products for this tenant.</p>
        @endforelse
    </div>
</div>
