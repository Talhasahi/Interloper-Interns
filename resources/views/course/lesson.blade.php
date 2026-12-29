<x-layouts.course :title="'Lesson '.$lesson['number'].' · '.$lesson['title']" :modules="$modules" :lesson="$lesson" :completed="$completed">
    <div class="mx-auto grid max-w-6xl gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
        <article class="rounded-3xl border border-slate-800 bg-slate-900 p-6 lg:p-8">
            <p class="text-sm font-semibold text-sky-400">Lesson {{ $lesson['number'] }} of {{ $lessonCount }}</p>
            <h1 class="mt-2 text-3xl font-semibold text-white">{{ $lesson['title'] }}</h1>
            <p class="mt-3 rounded-xl bg-slate-800 px-4 py-3 text-sm text-amber-200">Try this: {{ $lesson['try_this'] }}</p>

            <div class="lesson-body mt-8">
                {!! $html !!}
            </div>

            <div class="mt-10 flex flex-wrap items-center justify-between gap-3 border-t border-slate-800 pt-6">
                @if ($previous)
                    <a href="{{ route('lessons.show', $previous['slug']) }}" class="text-sm text-slate-300 hover:text-white">← {{ $previous['title'] }}</a>
                @else
                    <span></span>
                @endif

                <form method="POST" action="{{ route('lessons.complete', $lesson['slug']) }}">
                    @csrf
                    <button class="rounded-xl bg-emerald-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-emerald-400">
                        Mark complete{{ $next ? ' and continue' : '' }}
                    </button>
                </form>

                @if ($next)
                    <a href="{{ route('lessons.show', $next['slug']) }}" class="text-sm text-slate-300 hover:text-white">{{ $next['title'] }} →</a>
                @endif
            </div>
        </article>

        <aside class="grid gap-4 self-start">
            <div class="rounded-3xl border border-amber-400/30 bg-slate-900 p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-300">Live lab</p>
                @if ($lesson['lab'] === 'labs.product-catalog')
                    <div class="mt-4"><livewire:labs.product-catalog /></div>
                @elseif ($lesson['lab'] === 'labs.tenant-switcher')
                    <div class="mt-4"><livewire:labs.tenant-switcher /></div>
                @elseif ($lesson['lab'] === 'labs.price-calculator')
                    <div class="mt-4"><livewire:labs.price-calculator /></div>
                @elseif ($lesson['lab'] === 'labs.validation-form')
                    <div class="mt-4"><livewire:labs.validation-form /></div>
                @elseif ($lesson['lab'] === 'labs.csv-import')
                    <div class="mt-4"><livewire:labs.csv-import /></div>
                @elseif ($lesson['lab'] === 'labs.listing-board')
                    <div class="mt-4"><livewire:labs.listing-board /></div>
                @elseif ($lesson['lab'] === 'labs.volt-counter')
                    <div class="mt-4"><livewire:labs.volt-counter /></div>
                @elseif ($lesson['lab'] === 'labs.volt-catalog')
                    <div class="mt-4"><livewire:labs.volt-catalog /></div>
                @elseif ($lesson['lab'] === 'labs.volt-product-form')
                    <div class="mt-4"><livewire:labs.volt-product-form /></div>
                @else
                    <p class="mt-3 text-sm text-slate-300">
                        This lesson is explored in the project files and the labs page.
                        Open <a class="text-sky-400 underline" href="{{ route('labs.index') }}">all labs</a>
                        or the <a class="text-sky-400 underline" href="{{ route('volt-lab') }}">Volt lab page</a>.
                    </p>
                @endif
            </div>
        </aside>
    </div>
</x-layouts.course>
