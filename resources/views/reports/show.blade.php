@extends('layouts.app')

@section('title', 'Report')
@section('heading', 'Diagnostic Report')
@section('subheading', $file)

@section('content')
    <div class="mb-5 flex flex-wrap gap-3 print:hidden">
        <button type="button" onclick="window.print()" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold hover:bg-blue-500">Print / Save as PDF</button>
        <a href="{{ route('reports.download', $file) }}" class="rounded-lg border border-slate-700 px-4 py-2 text-sm hover:bg-slate-800">Download TXT</a>
        <a href="{{ route('reports') }}" class="rounded-lg border border-slate-700 px-4 py-2 text-sm hover:bg-slate-800">All reports</a>
    </div>

    <pre class="report overflow-x-auto rounded-xl border border-slate-800 bg-slate-900 p-6 font-mono text-xs leading-relaxed text-slate-200 print:border-0 print:bg-white print:p-0 print:text-black">{{ $content }}</pre>
@endsection
