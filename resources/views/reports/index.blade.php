@php
    use Illuminate\Support\Number;
@endphp

@extends('layouts.app')

@section('title', 'Reports')
@section('heading', 'Diagnostic Reports')
@section('subheading', 'A snapshot of this computer: hardware, Windows, storage, network, security and recent activity.')

@section('content')
    <x-card title="New Report">
        <p class="mb-4 text-sm text-slate-400">Collecting everything takes about half a minute.</p>
        <x-action-form :action="route('reports.store')" label="Generate diagnostic report" busy="Generating… please wait" />
    </x-card>

    <x-card title="Saved Reports" class="mt-5">
        @forelse ($reports as $report)
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-800 py-3 last:border-0">
                <div>
                    <a href="{{ route('reports.show', $report['file']) }}" class="font-medium text-blue-400 hover:underline">{{ $report['created_at']->format('j F Y, H:i') }}</a>
                    <p class="text-xs text-slate-500">{{ $report['file'] }} · {{ Number::fileSize($report['size'], 1) }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('reports.show', $report['file']) }}" class="rounded-lg border border-slate-700 px-3 py-1.5 text-sm hover:bg-slate-800">View / PDF</a>
                    <a href="{{ route('reports.download', $report['file']) }}" class="rounded-lg border border-slate-700 px-3 py-1.5 text-sm hover:bg-slate-800">Download TXT</a>
                    <x-action-form :action="route('reports.destroy', $report['file'])" method="DELETE" label="Delete" variant="neutral"
                        :confirm="'Delete the report from '.$report['created_at']->format('j F Y, H:i').'?'" busy="Deleting…" />
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-400">No reports yet.</p>
        @endforelse
    </x-card>
@endsection
