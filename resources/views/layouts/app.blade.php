<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-white">

<div id="page-loading" class="fixed inset-x-0 top-0 z-50 hidden h-1 animate-pulse bg-blue-500"></div>

<div class="lg:flex">
    <aside class="border-b border-slate-800 bg-slate-900/60 lg:sticky lg:top-0 lg:h-screen lg:w-64 lg:shrink-0 lg:border-r lg:border-b-0">
        <div class="px-6 py-5">
            <a href="{{ route('dashboard') }}" class="text-lg font-bold text-blue-400">BuhleTech PC Guardian</a>
            <p class="mt-1 text-xs text-slate-500">Local Windows management</p>
        </div>

        <nav class="flex gap-1 overflow-x-auto px-3 pb-3 lg:flex-col lg:overflow-visible">
            @foreach ([
                'dashboard' => 'Dashboard',
                'system' => 'Hardware & System',
                'date-time' => 'Date & Time',
                'network' => 'Network',
                'power' => 'Power',
                'maintenance' => 'Maintenance',
                'activity' => 'Activity Log',
                'reports' => 'Reports',
                'settings' => 'Settings',
            ] as $routeName => $label)
                <a href="{{ route($routeName) }}"
                   @class([
                       'whitespace-nowrap rounded-lg px-3 py-2 text-sm transition',
                       'bg-blue-500/15 font-semibold text-blue-300' => request()->routeIs($routeName, $routeName.'.*'),
                       'text-slate-300 hover:bg-slate-800 hover:text-white' => ! request()->routeIs($routeName, $routeName.'.*'),
                   ])>
                    {{ $label }}
                </a>
            @endforeach
        </nav>
    </aside>

    <main class="min-w-0 flex-1 p-6 lg:p-10">
        <header class="mb-8 flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold">@yield('heading')</h1>
                @hasSection('subheading')
                    <p class="mt-2 text-sm text-slate-400">@yield('subheading')</p>
                @endif
            </div>

            <span class="rounded-full bg-emerald-500/10 px-4 py-2 text-sm text-emerald-400">● Local Application</span>
        </header>

        @include('partials.flash')

        @yield('content')

        <footer class="mt-16 border-t border-slate-800 pt-6 text-center text-xs text-slate-500">
            BuhleTech PC Guardian &copy; {{ date('Y') }}
        </footer>
    </main>
</div>

<dialog id="confirm-dialog" class="m-auto w-full max-w-md rounded-xl border border-slate-700 bg-slate-900 p-6 text-white backdrop:bg-slate-950/80">
    <h2 class="text-lg font-semibold">Please confirm</h2>
    <p data-confirm-message class="mt-3 text-sm text-slate-300"></p>
    <div class="mt-6 flex justify-end gap-3">
        <button type="button" data-confirm-cancel class="rounded-lg border border-slate-700 px-4 py-2 text-sm hover:bg-slate-800">Cancel</button>
        <button type="button" data-confirm-accept class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold hover:bg-blue-500">Yes, continue</button>
    </div>
</dialog>

</body>
</html>
