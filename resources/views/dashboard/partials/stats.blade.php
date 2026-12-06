@php
    use Carbon\CarbonInterval;
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Number;

    $usedStorage = collect($system['drives'])->sum('used_bytes');
    $totalStorage = collect($system['drives'])->sum('total_bytes');
    $storagePercent = $totalStorage > 0 ? round($usedStorage / $totalStorage * 100, 1) : 0;
@endphp

<div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
    <x-card>
        <h3 class="text-sm text-slate-400">CPU Usage</h3>
        <p class="mt-4 text-3xl font-semibold">{{ $system['cpu']['load_percent'] }}%</p>
        <x-usage-bar :percent="$system['cpu']['load_percent']" class="mt-3" />
        <p class="mt-3 truncate text-xs text-slate-500" title="{{ $system['cpu']['name'] }}">{{ $system['cpu']['name'] }}</p>
    </x-card>

    <x-card>
        <h3 class="text-sm text-slate-400">Memory Usage</h3>
        <p class="mt-4 text-3xl font-semibold">{{ $system['memory']['used_percent'] }}%</p>
        <x-usage-bar :percent="$system['memory']['used_percent']" class="mt-3" />
        <p class="mt-3 text-xs text-slate-500">
            {{ Number::fileSize($system['memory']['free_bytes'], 1) }} available of {{ Number::fileSize($system['memory']['total_bytes'], 1) }}
        </p>
    </x-card>

    <x-card>
        <h3 class="text-sm text-slate-400">Disk Storage</h3>
        <p class="mt-4 text-3xl font-semibold">{{ $storagePercent }}%</p>
        <x-usage-bar :percent="$storagePercent" class="mt-3" />
        <p class="mt-3 text-xs text-slate-500">
            {{ Number::fileSize($totalStorage - $usedStorage, 1) }} free on {{ count($system['drives']) }} {{ Str::plural('drive', count($system['drives'])) }}
        </p>
    </x-card>

    <x-card>
        <h3 class="text-sm text-slate-400">Internet Status</h3>
        <p @class(['mt-4 text-3xl font-semibold', 'text-emerald-400' => $internet['online'], 'text-red-400' => ! $internet['online']])>
            {{ $internet['online'] ? 'Online' : 'Offline' }}
        </p>
        <p class="mt-3 text-xs text-slate-500">
            @if ($internet['online'])
                Latency {{ $internet['latency_ms'] }} ms · DNS {{ $internet['dns_working'] ? 'working' : 'not working' }}
            @else
                Public servers are not answering.
            @endif
        </p>
    </x-card>
</div>

<div class="mt-5 grid gap-5 lg:grid-cols-3">
    <x-card title="This Computer">
        <dl class="space-y-2 text-sm">
            <div class="flex justify-between gap-4"><dt class="text-slate-400">Computer name</dt><dd class="text-right font-medium">{{ $system['computer_name'] }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-400">Windows</dt><dd class="text-right">{{ $system['windows']['edition'] }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-400">Version</dt><dd class="text-right">{{ $system['windows']['version'] }} (build {{ $system['windows']['build'] }})</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-400">Processors</dt><dd class="text-right">{{ $system['cpu']['cores'] }} cores, {{ $system['cpu']['logical_processors'] }} logical</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-400">Total RAM</dt><dd class="text-right">{{ Number::fileSize($system['memory']['total_bytes'], 1) }}</dd></div>
        </dl>
    </x-card>

    <x-card title="Time & Uptime">
        <p class="text-3xl font-semibold">{{ Carbon::parse($system['local_time'])->format('H:i:s') }}</p>
        <p class="mt-1 text-sm text-slate-400">{{ Carbon::parse($system['local_time'])->format('l, j F Y') }}</p>
        <p class="mt-4 text-sm text-slate-400">
            Up for <span class="font-medium text-white">{{ CarbonInterval::seconds($system['uptime']['seconds'])->cascade()->forHumans(['parts' => 3]) }}</span>
        </p>
        <p class="mt-1 text-xs text-slate-500">Started {{ Carbon::parse($system['uptime']['booted_at'])->format('j M Y, H:i') }}</p>
    </x-card>

    <x-card title="Network Adapters">
        <ul class="space-y-3 text-sm">
            @forelse ($adapters as $adapter)
                <li class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-medium">{{ $adapter['name'] }} <span class="text-xs text-slate-500">{{ $adapter['type'] }}</span></p>
                        <p class="truncate text-xs text-slate-500">{{ $adapter['ipv4_addresses'][0] ?? 'No IP address' }}</p>
                    </div>
                    <x-status-badge :ok="$adapter['status'] === 'Up' ? true : ($adapter['enabled'] ? null : false)">{{ $adapter['status'] }}</x-status-badge>
                </li>
            @empty
                <li class="text-slate-400">No network adapters found.</li>
            @endforelse
        </ul>
    </x-card>
</div>

<x-card title="Storage" class="mt-5">
    <div class="grid gap-5 md:grid-cols-2">
        @foreach ($system['drives'] as $drive)
            <div>
                <div class="mb-2 flex justify-between text-sm">
                    <span class="font-medium">{{ $drive['letter'] }} {{ $drive['label'] ?: 'Local Disk' }}</span>
                    <span class="text-slate-400">{{ Number::fileSize($drive['free_bytes'], 1) }} free of {{ Number::fileSize($drive['total_bytes'], 1) }}</span>
                </div>
                <x-usage-bar :percent="$drive['used_percent']" />
            </div>
        @endforeach
    </div>
</x-card>
