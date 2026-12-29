<?php

use Livewire\Volt\Component;

new class extends Component {
    public int $count = 0;

    public function increment(): void
    {
        $this->count++;
    }
}; ?>

<div class="grid gap-3">
    <p class="text-sm text-slate-300">Count: {{ $count }}</p>
    <button type="button" wire:click="increment" class="rounded-lg bg-sky-500 px-3 py-2 text-sm font-semibold text-white">
        +
    </button>
</div>
