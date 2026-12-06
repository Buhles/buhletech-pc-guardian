@use('App\Enums\ActivityStatus')

@extends('layouts.app')

@section('title', 'Activity Log')
@section('heading', 'Activity Log')
@section('subheading', 'Every action taken through PC Guardian, whether it worked or not.')

@section('content')
    <form method="GET" action="{{ route('activity') }}" class="mb-5 flex flex-wrap items-end gap-3">
        <label class="text-sm">
            <span class="mb-1 block text-slate-400">Area</span>
            <select name="category" class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                <option value="">All areas</option>
                @foreach ($categories as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['category'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm">
            <span class="mb-1 block text-slate-400">Status</span>
            <select name="status" class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                <option value="">Any status</option>
                @foreach (ActivityStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? null) === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="rounded-lg border border-slate-700 px-4 py-2 text-sm hover:bg-slate-800">Filter</button>
    </form>

    <x-card>
        @include('activity.partials.table', ['activities' => $activities])

        @if ($activities->hasPages())
            <div class="mt-5 flex items-center justify-between text-sm">
                <span class="text-slate-400">Page {{ $activities->currentPage() }} of {{ $activities->lastPage() }}</span>
                <div class="flex gap-2">
                    @if ($activities->previousPageUrl())
                        <a href="{{ $activities->previousPageUrl() }}" class="rounded-lg border border-slate-700 px-3 py-1.5 hover:bg-slate-800">Newer</a>
                    @endif
                    @if ($activities->nextPageUrl())
                        <a href="{{ $activities->nextPageUrl() }}" class="rounded-lg border border-slate-700 px-3 py-1.5 hover:bg-slate-800">Older</a>
                    @endif
                </div>
            </div>
        @endif
    </x-card>
@endsection
