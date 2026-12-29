<?php

use App\Models\Product;
use App\Models\Tenant;
use Livewire\Component;

new class extends Component
{
    public ?int $tenantId = null;

    public function mount(): void
    {
        $this->tenantId = session('tenant_id');
    }

    public function updatedTenantId(): void
    {
        session(['tenant_id' => $this->tenantId]);
        $this->dispatch('tenant-changed');
        $this->dispatch('catalog-changed');
    }

    public function with(): array
    {
        return [
            'tenants' => Tenant::query()->orderBy('name')->get(),
            'productCount' => Product::query()->where('tenant_id', $this->tenantId)->count(),
            'currentTenant' => Tenant::query()->find($this->tenantId),
        ];
    }
};
?>

<div class="grid gap-3">
    <label class="grid gap-1 text-sm">
        <span class="text-slate-300">Current store</span>
        <select wire:model.live="tenantId" class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-white">
            @foreach ($tenants as $tenant)
                <option value="{{ $tenant->id }}">{{ $tenant->name }}</option>
            @endforeach
        </select>
    </label>
    <p class="text-sm text-slate-300">
        {{ $currentTenant?->name }} has <span class="font-semibold text-white">{{ $productCount }}</span> products.
        Switch stores and open the catalog lab to see isolation.
    </p>
</div>
