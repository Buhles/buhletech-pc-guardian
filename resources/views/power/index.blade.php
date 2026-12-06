@extends('layouts.app')

@section('title', 'Power')
@section('heading', 'Power Management')
@section('subheading', 'Every action asks for confirmation first.')

@section('content')
    @if (session('shutdownPending'))
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-amber-500/30 bg-amber-500/10 px-5 py-4">
            <p class="text-sm text-amber-300">A restart or shutdown is scheduled. Changed your mind?</p>
            <x-action-form :action="route('power.cancel')" label="Cancel it" variant="neutral" busy="Cancelling…" />
        </div>
    @endif

    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['restart', 'Restart', "Restarts Windows in {$delaySeconds} seconds.", "Restart the computer in {$delaySeconds} seconds? Save your work first.", true, 'primary'],
            ['shutdown', 'Shut down', "Shuts Windows down in {$delaySeconds} seconds.", "Shut down the computer in {$delaySeconds} seconds? Save your work first.", true, 'danger'],
            ['sleep', 'Sleep', 'Low-power mode; resumes quickly. Needs power to keep your work.', 'Put the computer to sleep now?', $power['sleep_supported'], 'neutral'],
            ['hibernate', 'Hibernate', 'Saves your session to disk and powers off. Safe during power cuts.', 'Hibernate the computer now?', $power['hibernate_enabled'], 'neutral'],
        ] as [$action, $label, $description, $confirm, $available, $variant])
            <x-card>
                <h2 class="font-semibold">{{ $label }}</h2>
                <p class="mt-2 min-h-10 text-sm text-slate-400">{{ $description }}</p>
                <div class="mt-4">
                    @if ($available)
                        <x-action-form :action="route('power.perform')" :fields="['action' => $action]" :label="$label" :confirm="$confirm" :variant="$variant" />
                    @else
                        <x-status-badge :ok="false">Not available</x-status-badge>
                    @endif
                </div>
            </x-card>
        @endforeach
    </div>

    <div class="mt-5 grid gap-5 lg:grid-cols-2">
        <x-card title="Power Information">
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-slate-400">Power plan</dt><dd>{{ $power['power_plan'] ?? 'Unknown' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">Power source</dt><dd>{{ $power['power_source'] === 'Online' ? 'Mains power' : ($power['power_source'] === 'Offline' ? 'Battery' : $power['power_source']) }}</dd></div>
                @if ($power['battery'])
                    <div class="flex justify-between"><dt class="text-slate-400">Battery</dt><dd>{{ $power['battery']['percent'] }}%{{ $power['battery']['charging'] ? ', charging' : '' }}{{ $power['battery']['minutes_remaining'] ? ' · about '.$power['battery']['minutes_remaining'].' minutes left' : '' }}</dd></div>
                @else
                    <div class="flex justify-between"><dt class="text-slate-400">Battery</dt><dd>None detected</dd></div>
                @endif
                <div class="flex justify-between"><dt class="text-slate-400">Sleep</dt><dd><x-status-badge :ok="$power['sleep_supported']">{{ $power['sleep_supported'] ? 'Supported' : 'Not supported' }}</x-status-badge></dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">Hibernation</dt><dd>
                    <x-status-badge :ok="$power['hibernate_enabled']">
                        {{ $power['hibernate_enabled'] ? 'Enabled' : ($power['hibernate_supported'] ? 'Supported, turned off' : 'Not supported') }}
                    </x-status-badge>
                </dd></div>
            </dl>
            @if ($power['available_states'])
                <p class="mt-4 text-xs text-slate-500">Available power states: {{ implode(', ', $power['available_states']) }}</p>
            @endif
            @if (! $power['hibernate_enabled'] && $power['hibernate_supported'])
                <p class="mt-2 text-xs text-slate-500">To turn hibernation on, run <code class="text-slate-300">powercfg /hibernate on</code> in an administrator command prompt.</p>
            @endif
        </x-card>

        <x-card title="About Power Cuts">
            <p class="text-sm text-slate-400">
                Software alone cannot protect against sudden power loss or recover unsaved work.
                A UPS (uninterruptible power supply) and saving often, or autosave in your programs, remain the real protection.
            </p>
            <p class="mt-3 text-sm text-slate-400">
                After a power cut, check <a href="{{ route('date-time') }}" class="text-blue-400 hover:underline">Date &amp; Time</a>:
                the clock is often wrong when the computer restarts.
            </p>
            <div class="mt-5 border-t border-slate-800 pt-4">
                <x-action-form :action="route('power.cancel')" label="Cancel a scheduled restart or shutdown" variant="neutral" busy="Cancelling�" />
            </div>
        </x-card>
    </div>
@endsection
