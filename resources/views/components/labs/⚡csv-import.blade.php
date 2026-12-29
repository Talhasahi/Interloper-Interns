<?php

use App\Actions\ImportCsvRowsAction;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public string $csv = "sku,title,category,cost,price,quantity\nLAB-100,Lab Mouse,Electronics,10,16.50,4\n,Missing SKU,Electronics,8,12,1\nLAB-101,Bad Price,Office,9,not-a-price,2";

    public int $imported = 0;

    /** @var list<array{row: int, errors: list<string>}> */
    public array $failed = [];

    #[On('tenant-changed')]
    public function refreshTenant(): void
    {
        $this->imported = 0;
        $this->failed = [];
    }

    public function import(ImportCsvRowsAction $importCsvRows): void
    {
        $result = $importCsvRows->handle((int) session('tenant_id'), $this->csv);
        $this->imported = $result['imported'];
        $this->failed = $result['failed'];
        $this->dispatch('catalog-changed');
    }
};
?>

<div class="grid gap-3">
    <textarea wire:model="csv" rows="7" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 font-mono text-xs text-white"></textarea>
    <button wire:click="import" class="rounded-lg bg-sky-500 px-3 py-2 text-sm font-semibold text-white">Import CSV</button>
    <p class="text-sm text-slate-300">Imported: {{ $imported }} · Failed: {{ count($failed) }}</p>
    @foreach ($failed as $failure)
        <p class="text-xs text-rose-400">Row {{ $failure['row'] }}: {{ implode(' ', $failure['errors']) }}</p>
    @endforeach
</div>
