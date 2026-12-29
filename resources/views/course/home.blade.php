<x-layouts.course title="Interloper Interns Course" :modules="$modules" :completed="$completed">
    <div class="mx-auto grid max-w-5xl gap-8">
        <section class="rounded-3xl border border-slate-800 bg-gradient-to-br from-slate-900 to-slate-950 p-8">
            <p class="text-sm font-semibold uppercase tracking-[0.2em] text-sky-400">Beginner to advanced</p>
            <h1 class="mt-3 text-4xl font-semibold tracking-tight text-white">Interloper Interns Course</h1>
            <p class="mt-4 max-w-2xl text-lg text-slate-300">
                This course is a Laravel project. Read a lesson, then use the live lab: catalog, tenants, validation, CSV import, pricing rules, listing sync, and Laravel Volt pages.
            </p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('lessons.show', 'php-8-fundamentals') }}" class="rounded-xl bg-sky-500 px-5 py-3 font-semibold text-white hover:bg-sky-400">Start lesson 1</a>
                <a href="{{ route('labs.index') }}" class="rounded-xl border border-slate-700 px-5 py-3 font-semibold text-slate-100 hover:bg-slate-800">Jump to labs</a>
            </div>
            <p class="mt-4 text-sm text-slate-400">{{ count($completed) }} of {{ $lessonCount }} lessons marked complete</p>
        </section>

        <section class="grid gap-4">
            @foreach ($modules as $module)
                <article class="rounded-2xl border border-slate-800 bg-slate-900 p-5">
                    <h2 class="text-lg font-semibold text-white">{{ $module['title'] }}</h2>
                    <ul class="mt-3 grid gap-2 md:grid-cols-2">
                        @foreach ($module['lessons'] as $item)
                            <li>
                                <a href="{{ route('lessons.show', $item['slug']) }}" class="text-sm text-slate-300 hover:text-white">
                                    {{ $item['number'] }}. {{ $item['title'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </article>
            @endforeach
        </section>
    </div>
</x-layouts.course>
