@extends('layouts.app')

@section('title', 'Maintenance')
@section('heading', 'Windows Maintenance & Diagnostics')
@section('subheading', 'Check Windows health and run maintenance tools. Tasks that need administrator rights ask for permission.')

@section('content')
    @foreach ($runningTasks as $runningTask)
        <div class="mb-5" data-live-url="{{ route('maintenance.tasks.progress', $runningTask) }}" data-live-interval="3">
            <x-card :title="$runningTask->description">
                <p class="animate-pulse text-sm text-slate-400">Reading progress…</p>
            </x-card>
        </div>
    @endforeach

    <div class="grid gap-5 lg:grid-cols-2">
        <div data-live-url="{{ route('maintenance.security') }}">
            <x-card title="Security & Updates">
                <p class="animate-pulse text-sm text-slate-400">Checking Defender, Firewall and Windows Update…</p>
            </x-card>
        </div>

        <div data-live-url="{{ route('maintenance.services') }}">
            <x-card title="Important Windows Services">
                <p class="animate-pulse text-sm text-slate-400">Checking services…</p>
            </x-card>
        </div>
    </div>

    <h2 class="mt-10 mb-4 text-xl font-semibold">System Health Tools</h2>
    <div class="grid gap-5 md:grid-cols-3">
        @foreach ($tasks as $task => $details)
            <x-card :title="$details['name']">
                <p class="min-h-10 text-sm text-slate-400">{{ $details['description'] }}</p>
                <div class="mt-4">
                    <x-action-form :action="route('maintenance.tasks.start')" :fields="['task' => $task]" label="Start" busy="Starting…" />
                </div>
            </x-card>
        @endforeach
    </div>

    <div class="mt-5 grid gap-5 lg:grid-cols-2">
        <x-card title="Clean Temporary Files">
            <p class="text-sm text-slate-400">Deletes temporary files older than one day. Files in use by open programs are left alone.</p>
            <div class="mt-4 flex flex-wrap gap-3">
                <x-action-form :action="route('maintenance.temp-files')" :fields="['location' => 'user']" label="Clean my temporary files"
                    confirm="Delete your temporary files older than one day?" busy="Cleaning…" />
                <x-action-form :action="route('maintenance.temp-files')" :fields="['location' => 'windows']" label="Clean Windows temporary files" variant="neutral"
                    confirm="Delete Windows temporary files older than one day? Windows will ask for administrator permission." busy="Cleaning…" />
            </div>
        </x-card>

        <x-card title="Network Diagnostics">
            @if ($diagnostics = session('diagnostics'))
                <ul class="mb-4 space-y-2 text-sm">
                    @foreach ($diagnostics['steps'] as $step)
                        <li class="flex items-start gap-3">
                            <x-status-badge :ok="$step['passed']">{{ $step['passed'] ? 'Pass' : 'Fail' }}</x-status-badge>
                            <span><span class="font-medium">{{ $step['name'] }}</span> <span class="text-slate-400">— {{ $step['detail'] }}</span></span>
                        </li>
                    @endforeach
                </ul>
                <p @class(['mb-4 text-sm font-medium', 'text-emerald-400' => $diagnostics['passed'], 'text-amber-400' => ! $diagnostics['passed']])>{{ $diagnostics['advice'] }}</p>
            @else
                <p class="mb-4 text-sm text-slate-400">Checks the adapter, the router, the internet and name resolution, step by step.</p>
            @endif
            <x-action-form :action="route('maintenance.network-diagnostics')" label="Run network diagnostics" busy="Diagnosing…" />
        </x-card>
    </div>

    <x-card title="Maintenance History" class="mt-5">
        <x-slot:actions>
            <a href="{{ route('activity', ['category' => 'maintenance']) }}" class="text-sm text-blue-400 hover:underline">View all</a>
        </x-slot:actions>
        @include('activity.partials.table', ['activities' => $history])
    </x-card>
@endsection
