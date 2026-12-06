@props(['percent'])

<div {{ $attributes->class('h-2 w-full overflow-hidden rounded-full bg-slate-800') }}>
    <div @class([
        'h-full rounded-full',
        'bg-emerald-500' => $percent < 70,
        'bg-amber-500' => $percent >= 70 && $percent < 90,
        'bg-red-500' => $percent >= 90,
    ]) style="width: {{ min(100, max(0, $percent)) }}%"></div>
</div>
