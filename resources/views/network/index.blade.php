@extends('layouts.app')

@section('title', 'Network')
@section('heading', 'Network Management')
@section('subheading', 'Adapters, addresses and connection tests.')

@section('content')
    <div class="grid gap-5 lg:grid-cols-2">
        <x-card title="Internet Connection">
            @if ($internet = session('internet'))
                <div class="mb-4 flex items-center gap-3">
                    <x-status-badge :ok="$internet['online']">{{ $internet['online'] ? 'Online' : 'Offline' }}</x-status-badge>
                    @if ($internet['online'])
                        <span class="text-sm text-slate-300">{{ $internet['latency_ms'] }} ms latency · DNS {{ $internet['dns_working'] ? 'working' : 'not working' }}</span>
                    @endif
                </div>
                <ul class="mb-4 space-y-1 text-sm text-slate-400">
                    @foreach ($internet['checks'] as $check)
                        <li>{{ $check['target'] }}: {{ $check['success'] ? $check['latency_ms'].' ms' : $check['status'] }}</li>
                    @endforeach
                </ul>
            @else
                <p class="mb-4 text-sm text-slate-400">Checks whether public servers answer and website names resolve.</p>
            @endif

            <x-action-form :action="route('network.internet-test')" label="Test internet connection" busy="Testing…" />
        </x-card>

        <x-card title="Ping Test">
            <form method="POST" action="{{ route('network.ping') }}" class="flex flex-wrap gap-3">
                @csrf
                <input type="text" name="target" value="{{ $pingTarget }}" required maxlength="253"
                       class="min-w-0 flex-1 rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                       placeholder="8.8.8.8 or google.com">
                <select name="count" class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                    @foreach ([4, 2, 10] as $count)
                        <option value="{{ $count }}">{{ $count }} pings</option>
                    @endforeach
                </select>
                <button type="submit" data-busy-label="Pinging…" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold hover:bg-blue-500 disabled:opacity-60">Ping</button>
            </form>

            @if ($ping = session('ping'))
                <div class="mt-5 rounded-lg bg-slate-950 p-4 text-sm">
                    <p class="font-medium">
                        {{ $ping['target'] }}: {{ $ping['received'] }} of {{ $ping['sent'] }} replies ({{ $ping['loss_percent'] }}% loss)
                    </p>
                    @if ($ping['avg_ms'] !== null)
                        <p class="mt-1 text-slate-400">Latency: minimum {{ $ping['min_ms'] }} ms · average {{ $ping['avg_ms'] }} ms · maximum {{ $ping['max_ms'] }} ms</p>
                    @endif
                    <ol class="mt-3 space-y-0.5 font-mono text-xs text-slate-400">
                        @foreach ($ping['replies'] as $reply)
                            <li>#{{ $loop->iteration }} {{ $reply['success'] ? 'reply from '.$reply['address'].' in '.$reply['latency_ms'].' ms' : $reply['status'] }}</li>
                        @endforeach
                    </ol>
                </div>
            @endif
        </x-card>
    </div>

    <h2 class="mt-10 mb-4 text-xl font-semibold">Network Adapters</h2>

    <div class="grid gap-5 lg:grid-cols-2">
        @forelse ($adapters as $adapter)
            <x-card>
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="font-semibold">{{ $adapter['name'] }} <span class="ml-1 text-xs font-normal text-slate-500">{{ $adapter['type'] }}</span></h3>
                        <p class="mt-1 text-xs text-slate-500">{{ $adapter['description'] }}</p>
                    </div>
                    <x-status-badge :ok="$adapter['status'] === 'Up' ? true : ($adapter['enabled'] ? null : false)">{{ $adapter['status'] }}</x-status-badge>
                </div>

                <dl class="mt-4 space-y-1.5 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-slate-400">IP address</dt><dd class="text-right">{{ implode(', ', $adapter['ipv4_addresses']) ?: '—' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-400">Default gateway</dt><dd class="text-right">{{ implode(', ', $adapter['gateways']) ?: '—' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-400">DNS servers</dt><dd class="text-right">{{ implode(', ', $adapter['dns_servers']) ?: '—' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-400">Address from router (DHCP)</dt><dd class="text-right">{{ $adapter['dhcp_enabled'] ? 'Yes' : 'No' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-400">Link speed</dt><dd class="text-right">{{ $adapter['link_speed'] ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-400">MAC address</dt><dd class="text-right font-mono text-xs">{{ $adapter['mac_address'] }}</dd></div>
                </dl>

                <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-800 pt-4">
                    @if ($adapter['enabled'])
                        @if ($adapter['wifi_radio'] === 'off')
                            <x-action-form :action="route('network.wifi')" :fields="['name' => $adapter['name'], 'state' => 'on']" label="Turn Wi-Fi on"
                                :confirm="'Turn Wi-Fi on for '.$adapter['name'].'?'" busy="Turning on…" />
                        @elseif ($adapter['wifi_radio'] === 'on')
                            <x-action-form :action="route('network.wifi')" :fields="['name' => $adapter['name'], 'state' => 'off']" label="Turn Wi-Fi off" variant="neutral"
                                :confirm="'Turn Wi-Fi off for '.$adapter['name'].'? It disconnects from its wireless network.'" busy="Turning off…" />
                        @endif
                        <x-action-form :action="route('network.adapter')" :fields="['name' => $adapter['name'], 'action' => 'restart']" label="Restart"
                            :confirm="'Restart '.$adapter['name'].'? The connection drops for a few seconds.'" busy="Restarting…" />
                        <x-action-form :action="route('network.adapter')" :fields="['name' => $adapter['name'], 'action' => 'disable']" label="Disable" variant="danger"
                            :confirm="'Disable '.$adapter['name'].'? It stays off until you enable it again.'" busy="Disabling…" />
                    @else
                        <x-action-form :action="route('network.adapter')" :fields="['name' => $adapter['name'], 'action' => 'enable']" label="Enable"
                            :confirm="'Enable '.$adapter['name'].'?'" busy="Enabling…" />
                    @endif
                </div>
            </x-card>
        @empty
            <x-card><p class="text-sm text-slate-400">No physical network adapters were found.</p></x-card>
        @endforelse
    </div>
    <p class="mt-4 text-xs text-slate-500">Changing an adapter needs administrator permission; Windows will ask.</p>
@endsection
