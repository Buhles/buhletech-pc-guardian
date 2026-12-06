@props(['title' => null])

<section {{ $attributes->class('rounded-xl border border-slate-800 bg-slate-900 p-6') }}>
    @if ($title || isset($actions))
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            @if ($title)
                <h2 class="font-semibold">{{ $title }}</h2>
            @endif
            {{ $actions ?? '' }}
        </div>
    @endif

    {{ $slot }}
</section>
