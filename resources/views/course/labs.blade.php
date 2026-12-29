<x-layouts.course title="Labs · Interloper Interns Course" :modules="app(\App\Support\CourseCatalog::class)->modules()" :completed="session('completed_lessons', [])">
    <div class="mx-auto grid max-w-6xl gap-6">
        <div>
            <h1 class="text-3xl font-semibold text-white">Live labs</h1>
            <p class="mt-2 text-slate-300">These screens are real Laravel features. Change data here, then refresh a lesson and see the same records.</p>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <section class="rounded-3xl border border-slate-800 bg-slate-900 p-5">
                <h2 class="font-semibold text-white">Tenant switcher</h2>
                <div class="mt-4"><livewire:labs.tenant-switcher /></div>
            </section>
            <section class="rounded-3xl border border-slate-800 bg-slate-900 p-5">
                <h2 class="font-semibold text-white">Price calculator</h2>
                <div class="mt-4"><livewire:labs.price-calculator /></div>
            </section>
            <section class="rounded-3xl border border-slate-800 bg-slate-900 p-5 xl:col-span-2">
                <h2 class="font-semibold text-white">Product catalog</h2>
                <div class="mt-4"><livewire:labs.product-catalog /></div>
            </section>
            <section class="rounded-3xl border border-slate-800 bg-slate-900 p-5">
                <h2 class="font-semibold text-white">Validation form</h2>
                <div class="mt-4"><livewire:labs.validation-form /></div>
            </section>
            <section class="rounded-3xl border border-slate-800 bg-slate-900 p-5">
                <h2 class="font-semibold text-white">CSV import</h2>
                <div class="mt-4"><livewire:labs.csv-import /></div>
            </section>
            <section class="rounded-3xl border border-slate-800 bg-slate-900 p-5 xl:col-span-2">
                <h2 class="font-semibold text-white">Listing board</h2>
                <div class="mt-4"><livewire:labs.listing-board /></div>
            </section>
        </div>
    </div>
</x-layouts.course>
