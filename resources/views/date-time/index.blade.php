@php
    use Illuminate\Support\Carbon;

    $localTime = Carbon::parse($dateTime['local_time']);
@endphp

@extends('layouts.app')

@section('title', 'Date & Time')
@section('heading', 'Date & Time')
@section('subheading', 'Keep the clock correct, especially after a power cut.')

@section('content')
    <div class="grid gap-5 lg:grid-cols-3">
        <x-card title="Current Time" class="lg:col-span-2">
            <p class="text-5xl font-semibold tracking-tight">{{ $localTime->format('H:i:s') }}</p>
            <p class="mt-2 text-lg text-slate-300">{{ $localTime->format('l, j F Y') }}</p>

            <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-400">Time zone</dt><dd class="font-medium">{{ $dateTime['time_zone']['name'] }}</dd></div>
                <div><dt class="text-slate-400">UTC time</dt><dd class="font-medium">{{ Carbon::parse($dateTime['utc_time'])->utc()->format('H:i:s') }} UTC</dd></div>
                <div><dt class="text-slate-400">Time source</dt><dd class="font-medium">{{ $dateTime['source'] ?? $dateTime['ntp_server'] ?? 'Unknown' }}</dd></div>
                <div><dt class="text-slate-400">Last successful sync</dt><dd class="font-medium">{{ $dateTime['last_sync'] ?? 'Unknown' }}</dd></div>
            </dl>

            <div class="mt-6 border-t border-slate-800 pt-6">
                <x-action-form :action="route('date-time.sync')" label="Synchronise now" busy="Synchronising…" />
                <p class="mt-3 text-xs text-slate-500">Windows asks for administrator permission. The computer needs an internet connection.</p>
            </div>
        </x-card>

        <div class="space-y-5">
            <x-card title="Automatic Synchronisation">
                <div class="flex items-center justify-between">
                    <span class="text-sm text-slate-400">Status</span>
                    <x-status-badge :ok="$dateTime['automatic_sync']">{{ $dateTime['automatic_sync'] ? 'On' : 'Off' }}</x-status-badge>
                </div>
                <p class="mt-3 text-sm text-slate-400">
                    @if ($dateTime['automatic_sync'])
                        Windows corrects the clock regularly from {{ Str::before($dateTime['ntp_server'] ?? 'the internet', ',') }}.
                    @else
                        The clock is not corrected automatically. After a power cut it may be wrong.
                    @endif
                </p>
                <div class="mt-4">
                    @if ($dateTime['automatic_sync'])
                        <x-action-form :action="route('date-time.automatic-sync')" :fields="['state' => 'off']" label="Turn off" variant="neutral" />
                    @else
                        <x-action-form :action="route('date-time.automatic-sync')" :fields="['state' => 'on']" label="Turn on" />
                    @endif
                </div>
            </x-card>

            <x-card title="Windows Time Service">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-400">Status</dt><dd><x-status-badge :ok="$dateTime['service']['status'] === 'Running' ? true : null">{{ $dateTime['service']['status'] }}</x-status-badge></dd></div>
                    <div class="flex justify-between"><dt class="text-slate-400">Start type</dt><dd>{{ $dateTime['service']['start_type'] ?? 'Unknown' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-400">Sync mode</dt><dd>{{ $dateTime['sync_type'] }}</dd></div>
                </dl>
                @if ($dateTime['service']['status'] !== 'Running')
                    <p class="mt-3 text-xs text-slate-500">The service starts by itself when Windows needs it. "Synchronise now" starts it.</p>
                @endif
            </x-card>
        </div>
    </div>
@endsection
