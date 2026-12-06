@props(['ok' => null])

<span {{ $attributes->class([
    'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium',
    'bg-emerald-500/10 text-emerald-400' => $ok === true,
    'bg-red-500/10 text-red-400' => $ok === false,
    'bg-slate-700/50 text-slate-300' => $ok === null,
]) }}>{{ $slot }}</span>
