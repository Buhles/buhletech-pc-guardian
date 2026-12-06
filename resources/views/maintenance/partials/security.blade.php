@php
    use Illuminate\Support\Carbon;

    $formatDate = fn (?string $date): string => $date ? Carbon::parse($date)->format('j M Y, H:i') : 'Never';
    $firewallOn = $firewall['available'] && collect($firewall['profiles'])->every(fn (array $profile): bool => $profile['enabled']);
@endphp

<x-card title="Security & Updates">
    <div class="space-y-5 text-sm">
        <div>
            <div class="flex items-center justify-between">
                <h3 class="font-medium">Microsoft Defender</h3>
                @if ($defender['available'])
                    <x-status-badge :ok="$defender['antivirus_enabled'] && $defender['real_time_protection']">
                        {{ $defender['antivirus_enabled'] && $defender['real_time_protection'] ? 'Protected' : 'At risk' }}
                    </x-status-badge>
                @else
                    <x-status-badge>Unavailable</x-status-badge>
                @endif
            </div>
            @if ($defender['available'])
                <dl class="mt-2 space-y-1 text-slate-400">
                    <div class="flex justify-between"><dt>Real-time protection</dt><dd class="text-white">{{ $defender['real_time_protection'] ? 'On' : 'Off' }}</dd></div>
                    <div class="flex justify-between"><dt>Virus definitions updated</dt><dd class="text-white">{{ $formatDate($defender['signatures_updated_at']) }}</dd></div>
                    <div class="flex justify-between"><dt>Last quick scan</dt><dd class="text-white">{{ $formatDate($defender['last_quick_scan_at']) }}</dd></div>
                    <div class="flex justify-between"><dt>Last full scan</dt><dd class="text-white">{{ $formatDate($defender['last_full_scan_at']) }}</dd></div>
                </dl>
                @if ($defender['signatures_age_days'] > 7)
                    <p class="mt-2 text-amber-400">Virus definitions are {{ $defender['signatures_age_days'] }} days old. Run Windows Update.</p>
                @endif
            @else
                <p class="mt-2 text-slate-400">{{ $defender['error'] }}</p>
            @endif
        </div>

        <div class="border-t border-slate-800 pt-5">
            <div class="flex items-center justify-between">
                <h3 class="font-medium">Windows Firewall</h3>
                <x-status-badge :ok="$firewall['available'] ? $firewallOn : null">{{ $firewall['available'] ? ($firewallOn ? 'On' : 'Not fully on') : 'Unavailable' }}</x-status-badge>
            </div>
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach ($firewall['profiles'] as $profile)
                    <x-status-badge :ok="$profile['enabled']">{{ $profile['name'] }}: {{ $profile['enabled'] ? 'on' : 'off' }}</x-status-badge>
                @endforeach
            </div>
            @if ($firewall['available'] && ! $firewallOn)
                <p class="mt-2 text-amber-400">The firewall is off for some networks. Turn it on in Windows Security → Firewall &amp; network protection, unless another firewall protects this computer.</p>
            @endif
        </div>

        <div class="border-t border-slate-800 pt-5">
            <div class="flex items-center justify-between">
                <h3 class="font-medium">Windows Update</h3>
                <x-status-badge :ok="$windows_update['reboot_required'] ? false : null">{{ $windows_update['reboot_required'] ? 'Restart required' : 'Service '.Str::lower($windows_update['service_status']) }}</x-status-badge>
            </div>
            <dl class="mt-2 space-y-1 text-slate-400">
                <div class="flex justify-between"><dt>Last checked for updates</dt><dd class="text-white">{{ $formatDate($windows_update['last_search_at']) }}</dd></div>
                <div class="flex justify-between"><dt>Last updates installed</dt><dd class="text-white">{{ $formatDate($windows_update['last_install_at']) }}</dd></div>
                @if ($windows_update['last_hotfix'])
                    <div class="flex justify-between"><dt>Latest installed update</dt><dd class="text-white">{{ $windows_update['last_hotfix']['id'] }} ({{ Carbon::parse($windows_update['last_hotfix']['installed_on'])->format('j M Y') }})</dd></div>
                @endif
                <div class="flex justify-between"><dt>Service start type</dt><dd class="text-white">{{ $windows_update['service_start_type'] ?? 'Unknown' }}</dd></div>
            </dl>
            @if ($windows_update['service_start_type'] === 'Disabled')
                <p class="mt-2 text-amber-400">The Windows Update service is disabled, so this computer receives no security fixes.</p>
            @endif
        </div>
    </div>
</x-card>
