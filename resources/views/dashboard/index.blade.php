@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'System Overview')
@section('subheading', "Refreshes every {$refreshInterval} seconds.")

@section('content')
    <div data-live-url="{{ route('dashboard.stats') }}" data-live-interval="{{ $refreshInterval }}">
        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
            @foreach (['CPU Usage', 'Memory Usage', 'Disk Storage', 'Internet Status'] as $item)
                <x-card>
                    <h3 class="text-sm text-slate-400">{{ $item }}</h3>
                    <p class="mt-4 animate-pulse text-lg font-semibold text-slate-500">Reading…</p>
                </x-card>
            @endforeach
        </div>
    </div>

    <section class="mt-12">
        <h2 class="mb-6 text-xl font-semibold">PC Management</h2>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                ['date-time', 'Date & Time', 'Check the clock and synchronise it after a power cut.'],
                ['network', 'Internet Controls', 'Adapters, IP details, ping and connectivity tests.'],
                ['power', 'Power Management', 'Restart, shut down, sleep or hibernate safely.'],
                ['system', 'Storage & Hardware', 'CPU, memory, drives and disk health.'],
                ['maintenance', 'Windows Maintenance', 'SFC, DISM, Defender, Firewall, updates and cleanup.'],
                ['reports', 'System Diagnostics', 'Generate and export a diagnostic report.'],
            ] as [$routeName, $title, $description])
                <a href="{{ route($routeName) }}" class="rounded-xl border border-slate-800 bg-slate-900 p-6 transition hover:border-blue-500/50 hover:bg-slate-800/60">
                    <h3 class="font-semibold">{{ $title }}</h3>
                    <p class="mt-2 text-sm text-slate-400">{{ $description }}</p>
                </a>
            @endforeach
        </div>
    </section>
@endsection
