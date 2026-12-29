<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Interloper Interns Course' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
    <div class="flex min-h-screen">
        <aside class="sticky top-0 hidden h-screen w-80 shrink-0 flex-col border-r border-slate-800 bg-slate-900 lg:flex">
            <div class="border-b border-slate-800 px-5 py-5">
                <a href="{{ route('course.home') }}" class="text-lg font-semibold tracking-tight text-white">Interloper Interns</a>
                <p class="mt-1 text-sm text-slate-400">Interns course</p>
            </div>
            <nav class="flex-1 overflow-y-auto px-3 py-4">
                <a href="{{ route('labs.index') }}" class="mb-4 flex rounded-lg px-3 py-2 text-sm font-medium text-amber-300 hover:bg-slate-800">Open all labs</a>
                <div class="grid gap-3">
                    @foreach ($modules as $module)
                        <details class="rounded-xl border border-slate-800 bg-slate-950/50" open>
                            <summary class="cursor-pointer px-3 py-2 text-xs font-semibold uppercase tracking-wider text-slate-400">
                                {{ $module['title'] }}
                            </summary>
                            <div class="grid gap-1 px-2 pb-2">
                                @foreach ($module['lessons'] as $item)
                                    <a
                                        href="{{ route('lessons.show', $item['slug']) }}"
                                        class="rounded-lg px-3 py-2 text-sm {{ ($lesson['slug'] ?? null) === $item['slug'] ? 'bg-sky-500/20 text-white' : 'text-slate-300 hover:bg-slate-800' }}"
                                    >
                                        <span class="text-slate-500">{{ str_pad((string) $item['number'], 2, '0', STR_PAD_LEFT) }}</span>
                                        {{ $item['title'] }}
                                        @if (! empty($completed[$item['slug']]))
                                            <span class="text-emerald-400">✓</span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        </details>
                    @endforeach
                </div>
            </nav>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-10 border-b border-slate-800 bg-slate-900/95 px-4 py-3 lg:px-8">
                <div class="flex items-center justify-between gap-3">
                    <a href="{{ route('course.home') }}" class="font-semibold lg:hidden">Interloper Interns</a>
                    <p class="hidden text-sm text-slate-400 lg:block">Learn by reading, then try the lab on the same page.</p>
                    <a href="{{ route('labs.index') }}" class="rounded-lg bg-amber-400 px-3 py-1.5 text-sm font-semibold text-slate-950">Labs</a>
                </div>
                <details class="mt-3 lg:hidden">
                    <summary class="cursor-pointer text-sm text-slate-300">Lessons</summary>
                    <div class="mt-2 grid max-h-72 gap-3 overflow-y-auto">
                        @foreach ($modules as $module)
                            <div class="rounded-lg border border-slate-800 p-2">
                                <p class="px-2 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $module['title'] }}</p>
                                @foreach ($module['lessons'] as $item)
                                    <a href="{{ route('lessons.show', $item['slug']) }}" class="block rounded px-2 py-1 text-sm {{ ($lesson['slug'] ?? null) === $item['slug'] ? 'bg-sky-500/20 text-white' : 'text-slate-300' }}">
                                        {{ $item['number'] }}. {{ $item['title'] }}
                                        @if (! empty($completed[$item['slug']]))
                                            <span class="text-emerald-400">✓</span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </details>
            </header>

            <main class="flex-1 px-4 py-6 lg:px-8">
                {{ $slot }}
            </main>
        </div>
    </div>
    @livewireScripts
</body>
</html>
