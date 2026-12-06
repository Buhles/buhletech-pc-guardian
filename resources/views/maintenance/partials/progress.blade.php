@use('App\Enums\ActivityStatus')

<x-card :title="$activity->description">
    @if ($activity->status === ActivityStatus::Running)
        <div class="flex items-baseline justify-between text-sm">
            <span class="text-slate-400">Running since {{ $activity->created_at->format('H:i') }} · keep this computer on</span>
            <span class="text-2xl font-semibold">{{ $percent !== null ? number_format($percent, 1).'%' : '…' }}</span>
        </div>
        <x-usage-bar :percent="$percent ?? 0" class="mt-2" />
    @else
        <div data-live-stop class="flex items-center gap-3">
            <x-status-badge :ok="$activity->status === ActivityStatus::Success">{{ $activity->status->label() }}</x-status-badge>
            <span class="text-sm text-slate-300">Finished {{ $activity->finished_at?->format('j M Y, H:i') }}</span>
        </div>
        @if ($activity->result)
            <p class="mt-3 text-sm text-slate-300">{{ $activity->result }}</p>
        @endif
    @endif

    @if ($lines)
        <pre class="mt-4 max-h-48 overflow-auto rounded-lg bg-slate-950 p-4 text-xs text-slate-400">{{ implode("\n", array_slice($lines, -12)) }}</pre>
    @endif
</x-card>
