<?php

use App\Models\Tenant;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new
#[Layout('layouts.volt-lab')]
#[Title('Volt Lab')]
class extends Component {
    public function mount(): void
    {
        if (! session()->has('tenant_id')) {
            $tenantId = Tenant::query()->orderBy('id')->value('id');

            if ($tenantId !== null) {
                session(['tenant_id' => $tenantId]);
            }
        }
    }
}; ?>

<div class="grid gap-6">
    <div>
        <p class="text-sm font-semibold uppercase tracking-wider text-sky-400">Lesson 23 page</p>
        <h1 class="mt-2 text-3xl font-semibold text-white">Volt lab</h1>
        <p class="mt-2 text-slate-300">This full page is a Volt route. The counter, catalog, and form below are class-based Volt components.</p>
        <a href="{{ route('course.home') }}" class="mt-3 inline-block text-sm text-sky-400 underline">Back to course</a>
    </div>

    <section class="rounded-3xl border border-slate-800 bg-slate-900 p-5">
        <h2 class="font-semibold text-white">Counter</h2>
        <div class="mt-4"><livewire:labs.volt-counter /></div>
    </section>

    <section class="rounded-3xl border border-slate-800 bg-slate-900 p-5">
        <h2 class="font-semibold text-white">Catalog</h2>
        <div class="mt-4"><livewire:labs.volt-catalog /></div>
    </section>

    <section class="rounded-3xl border border-slate-800 bg-slate-900 p-5">
        <h2 class="font-semibold text-white">Product form</h2>
        <div class="mt-4"><livewire:labs.volt-product-form /></div>
    </section>
</div>
