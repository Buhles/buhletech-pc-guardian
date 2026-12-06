@extends('layouts.app')

@section('title', 'Settings')
@section('heading', 'Settings')

@section('content')
    <x-card class="max-w-2xl">
        <form method="POST" action="{{ route('settings.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <label class="block">
                <span class="text-sm font-medium">Dashboard refresh interval</span>
                <span class="block text-xs text-slate-500">How often the dashboard re-reads the computer, from 5 to 10 seconds.</span>
                <input type="number" name="refresh_interval" min="5" max="10" required value="{{ old('refresh_interval', $settings['refresh_interval']) }}"
                       class="mt-2 w-32 rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
            </label>

            <label class="block">
                <span class="text-sm font-medium">Default ping target</span>
                <span class="block text-xs text-slate-500">Host name or IP address offered on the Network page.</span>
                <input type="text" name="ping_target" maxlength="253" required value="{{ old('ping_target', $settings['ping_target']) }}"
                       class="mt-2 w-full max-w-sm rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
            </label>

            <label class="block">
                <span class="text-sm font-medium">Restart and shutdown delay</span>
                <span class="block text-xs text-slate-500">Seconds Windows waits before restarting or shutting down, so you can still cancel (10–300).</span>
                <input type="number" name="power_delay" min="10" max="300" required value="{{ old('power_delay', $settings['power_delay']) }}"
                       class="mt-2 w-32 rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
            </label>

            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold hover:bg-blue-500">Save settings</button>
        </form>
    </x-card>
@endsection
