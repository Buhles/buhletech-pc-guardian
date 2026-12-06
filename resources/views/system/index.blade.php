@php
    use Carbon\CarbonInterval;
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Number;
@endphp

@extends('layouts.app')

@section('title', 'Hardware & System')
@section('heading', 'Hardware & System')
@section('subheading', 'Processor, memory, storage and disk health. Reload the page for fresh figures.')

@section('content')
    <div class="grid gap-5 lg:grid-cols-2">
        <x-card title="Computer & Windows">
            <dl class="space-y-2 text-sm">
                @foreach ([
                    'Computer name' => $system['computer_name'],
                    'Manufacturer' => $system['manufacturer'],
                    'Model' => $system['model'],
                    'Windows edition' => $system['windows']['edition'],
                    'Version' => $system['windows']['version'].' (build '.$system['windows']['build'].')',
                    'Architecture' => $system['windows']['architecture'],
                    'Windows installed' => $system['windows']['installed_at'] ? Carbon::parse($system['windows']['installed_at'])->format('j M Y') : 'Unknown',
                    'Uptime' => CarbonInterval::seconds($system['uptime']['seconds'])->cascade()->forHumans(['parts' => 3]),
                ] as $label => $value)
                    <div class="flex justify-between gap-4 border-b border-slate-800/60 pb-2 last:border-0">
                        <dt class="text-slate-400">{{ $label }}</dt>
                        <dd class="text-right">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-card>

        <x-card title="Processor">
            <p class="text-sm font-medium">{{ $system['cpu']['name'] }}</p>
            <div class="mt-4 flex items-baseline justify-between text-sm">
                <span class="text-slate-400">Current utilisation</span>
                <span class="text-2xl font-semibold">{{ $system['cpu']['load_percent'] }}%</span>
            </div>
            <x-usage-bar :percent="$system['cpu']['load_percent']" class="mt-2" />
            <dl class="mt-5 grid grid-cols-2 gap-4 text-sm">
                <div><dt class="text-slate-400">Physical cores</dt><dd class="text-lg font-semibold">{{ $system['cpu']['cores'] }}</dd></div>
                <div><dt class="text-slate-400">Logical processors</dt><dd class="text-lg font-semibold">{{ $system['cpu']['logical_processors'] }}</dd></div>
                <div><dt class="text-slate-400">Maximum speed</dt><dd class="text-lg font-semibold">{{ number_format($system['cpu']['max_clock_mhz'] / 1000, 2) }} GHz</dd></div>
                <div><dt class="text-slate-400">Manufacturer</dt><dd class="text-lg font-semibold">{{ $system['cpu']['manufacturer'] }}</dd></div>
            </dl>
        </x-card>

        <x-card title="Memory">
            <div class="flex items-baseline justify-between text-sm">
                <span class="text-slate-400">In use</span>
                <span class="text-2xl font-semibold">{{ $system['memory']['used_percent'] }}%</span>
            </div>
            <x-usage-bar :percent="$system['memory']['used_percent']" class="mt-2" />
            <dl class="mt-5 grid grid-cols-3 gap-4 text-sm">
                <div><dt class="text-slate-400">Installed</dt><dd class="text-lg font-semibold">{{ Number::fileSize($system['memory']['total_bytes'], 1) }}</dd></div>
                <div><dt class="text-slate-400">In use</dt><dd class="text-lg font-semibold">{{ Number::fileSize($system['memory']['used_bytes'], 1) }}</dd></div>
                <div><dt class="text-slate-400">Available</dt><dd class="text-lg font-semibold">{{ Number::fileSize($system['memory']['free_bytes'], 1) }}</dd></div>
            </dl>
            @if ($system['memory']['used_percent'] >= 90)
                <p class="mt-4 text-sm text-amber-400">Memory is almost full. Closing unused programs or browser tabs will make the computer faster.</p>
            @endif
        </x-card>

        <x-card title="Disk Health">
            @forelse ($system['physical_disks'] as $disk)
                <div class="flex items-center justify-between gap-4 border-b border-slate-800/60 py-2 text-sm last:border-0">
                    <div>
                        <p class="font-medium">{{ $disk['name'] }}</p>
                        <p class="text-xs text-slate-500">{{ $disk['media_type'] }} · {{ Number::fileSize($disk['size_bytes'], 0) }} · {{ $disk['operational_status'] }}</p>
                    </div>
                    <x-status-badge :ok="$disk['health'] === 'Healthy'">{{ $disk['health'] }}</x-status-badge>
                </div>
            @empty
                <p class="text-sm text-slate-400">Windows does not report disk health on this computer.</p>
            @endforelse
        </x-card>
    </div>

    <x-card title="Drives" class="mt-5">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase text-slate-500">
                    <tr>
                        <th class="py-2 pr-4">Drive</th>
                        <th class="py-2 pr-4">File system</th>
                        <th class="py-2 pr-4 text-right">Capacity</th>
                        <th class="py-2 pr-4 text-right">Used</th>
                        <th class="py-2 pr-4 text-right">Free</th>
                        <th class="w-1/4 py-2">Usage</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @foreach ($system['drives'] as $drive)
                        <tr>
                            <td class="py-3 pr-4 font-medium">{{ $drive['letter'] }} {{ $drive['label'] ?: 'Local Disk' }}</td>
                            <td class="py-3 pr-4 text-slate-400">{{ $drive['file_system'] }}</td>
                            <td class="py-3 pr-4 text-right">{{ Number::fileSize($drive['total_bytes'], 1) }}</td>
                            <td class="py-3 pr-4 text-right">{{ Number::fileSize($drive['used_bytes'], 1) }}</td>
                            <td class="py-3 pr-4 text-right">{{ Number::fileSize($drive['free_bytes'], 1) }}</td>
                            <td class="py-3">
                                <div class="flex items-center gap-3">
                                    <x-usage-bar :percent="$drive['used_percent']" />
                                    <span class="w-12 text-right text-xs text-slate-400">{{ $drive['used_percent'] }}%</span>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>
@endsection
