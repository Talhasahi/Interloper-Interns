<?php

use App\Services\PriceCalculator;
use Livewire\Component;

new class extends Component
{
    public string $cost = '20';
    public string $markup = '25';
    public string $minimum = '9.99';

    public function with(PriceCalculator $calculator): array
    {
        $price = $calculator->sellingPrice(
            (float) $this->cost,
            (float) $this->markup,
            $this->minimum === '' ? null : (float) $this->minimum,
        );

        return [
            'sellingPrice' => $price,
        ];
    }
};
?>

<div class="grid gap-3">
    <label class="grid gap-1 text-sm">
        <span class="text-slate-300">Cost</span>
        <input type="number" step="0.01" wire:model.live="cost" class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-white">
    </label>
    <label class="grid gap-1 text-sm">
        <span class="text-slate-300">Markup %</span>
        <input type="number" step="0.01" wire:model.live="markup" class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-white">
    </label>
    <label class="grid gap-1 text-sm">
        <span class="text-slate-300">Minimum price</span>
        <input type="number" step="0.01" wire:model.live="minimum" class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-white">
    </label>
    <p class="rounded-lg bg-slate-950 px-3 py-2 text-sm text-emerald-300">Selling price: ${{ number_format($sellingPrice, 2) }}</p>
</div>
