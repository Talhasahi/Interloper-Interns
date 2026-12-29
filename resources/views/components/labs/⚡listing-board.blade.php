<?php

use App\Actions\ApplyPricingAndBlockRulesAction;
use App\Jobs\PublishDemoListingJob;
use App\Models\ChannelListing;
use App\Models\Product;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public string $status = '';

    #[On('tenant-changed')]
    #[On('catalog-changed')]
    public function refreshBoard(): void
    {
        $this->status = '';
    }

    public function applyRules(ApplyPricingAndBlockRulesAction $applyRules): void
    {
        Product::query()
            ->where('tenant_id', session('tenant_id'))
            ->each(fn (Product $product) => $applyRules->handle($product));

        $this->status = 'Pricing and block rules applied.';
        $this->dispatch('catalog-changed');
    }

    public function publish(int $productId): void
    {
        PublishDemoListingJob::dispatchSync((int) session('tenant_id'), $productId);
        $this->status = 'Listing job finished.';
    }

    public function with(): array
    {
        $tenantId = session('tenant_id');

        return [
            'products' => Product::query()->where('tenant_id', $tenantId)->orderBy('title')->get(),
            'listings' => ChannelListing::query()->where('tenant_id', $tenantId)->get()->keyBy('product_id'),
        ];
    }
};
?>

<div class="grid gap-3">
    <button wire:click="applyRules" class="rounded-lg border border-slate-600 px-3 py-2 text-sm text-white">Apply pricing and block rules</button>
    @if ($status !== '')
        <p class="text-sm text-emerald-300">{{ $status }}</p>
    @endif
    @foreach ($products as $product)
        @php($listing = $listings[$product->id] ?? null)
        <div wire:key="listing-{{ $product->id }}" class="rounded-lg border border-slate-800 bg-slate-950 px-3 py-2">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-medium text-white">{{ $product->title }}</p>
                    <p class="text-xs text-slate-400">{{ $listing?->status ?? 'not published' }} @if($product->is_blocked) · blocked @endif</p>
                    @if ($listing?->last_error)
                        <p class="text-xs text-rose-400">{{ $listing->last_error }}</p>
                    @endif
                    @if (is_array($listing?->payload))
                        <pre class="mt-2 overflow-x-auto rounded-lg bg-slate-900 p-2 text-xs text-slate-300">{{ json_encode($listing->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                    @endif
                </div>
                <button wire:click="publish({{ $product->id }})" class="rounded-lg bg-sky-500 px-3 py-1.5 text-xs font-semibold text-white">Publish</button>
            </div>
        </div>
    @endforeach
</div>
