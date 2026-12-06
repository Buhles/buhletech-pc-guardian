@extends('layouts.app')

@section('content')

    <div class="min-h-screen bg-slate-950 text-white">

        <div class="p-6 lg:p-10">

            <header class="mb-10 flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-blue-400">
                        BuhleTech PC Guardian
                    </h1>

                    <p class="mt-2 text-sm text-slate-400">
                        Your personal Windows management centre.
                    </p>
                </div>

                <span class="rounded-full bg-emerald-500/10 px-4 py-2 text-sm text-emerald-400">
                    ● Local Application
                </span>
            </header>

            <h2 class="mb-6 text-xl font-semibold">
                System Overview
            </h2>

            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">

                @foreach ([
                    'CPU Usage',
                    'Memory Usage',
                    'Disk Storage',
                    'Internet Status'
                ] as $item)

                    <div class="rounded-xl border border-slate-800 bg-slate-900 p-6">
                        <h3 class="text-sm text-slate-400">{{ $item }}</h3>

                        <p class="mt-4 text-lg font-semibold">
                            Awaiting diagnostics
                        </p>
                    </div>

                @endforeach

            </div>

            <section class="mt-12">

                <h2 class="mb-6 text-xl font-semibold">
                    PC Management
                </h2>

                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">

                    @foreach ([
                        'Date & Time',
                        'Internet Controls',
                        'Power Management',
                        'Storage Management',
                        'System Diagnostics',
                        'Windows Maintenance'
                    ] as $item)

                        <div class="rounded-xl border border-slate-800 bg-slate-900 p-6">
                            <h3 class="font-semibold">{{ $item }}</h3>

                            <p class="mt-2 text-sm text-slate-400">
                                Manage your Windows settings.
                            </p>
                        </div>

                    @endforeach

                </div>

            </section>

            <footer class="mt-16 border-t border-slate-800 pt-6 text-center text-xs text-slate-500">
                BuhleTech PC Guardian &copy; {{ date('Y') }}
            </footer>

        </div>

    </div>

@endsection
