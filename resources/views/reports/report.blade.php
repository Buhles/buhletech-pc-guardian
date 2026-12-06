@php
    use Carbon\CarbonInterval;
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Number;

    $date = fn (?string $value): string => $value ? Carbon::parse($value)->format('j M Y, H:i') : 'Never';
    $line = fn (string $label, mixed $value): string => str_pad($label, 28).$value;
@endphp
{{-- Plain-text report: unescaped output on purpose, it is saved as a .txt file and shown escaped in reports/show. --}}
BUHLETECH PC GUARDIAN - DIAGNOSTIC REPORT
==========================================
{!! $line('Generated', $generatedAt->format('j F Y, H:i:s')) !!}

COMPUTER
--------
{!! $line('Computer name', $system['computer_name']) !!}
{!! $line('Manufacturer / model', trim($system['manufacturer'].' '.$system['model'])) !!}
{!! $line('Windows', $system['windows']['edition']) !!}
{!! $line('Version', $system['windows']['version'].' (build '.$system['windows']['build'].', '.$system['windows']['architecture'].')') !!}
{!! $line('Uptime', CarbonInterval::seconds($system['uptime']['seconds'])->cascade()->forHumans(['parts' => 3])) !!}
{!! $line('Last started', $date($system['uptime']['booted_at'])) !!}

PROCESSOR
---------
{!! $line('Model', $system['cpu']['name']) !!}
{!! $line('Cores / logical processors', $system['cpu']['cores'].' / '.$system['cpu']['logical_processors']) !!}
{!! $line('Current utilisation', $system['cpu']['load_percent'].'%') !!}

MEMORY
------
{!! $line('Installed', Number::fileSize($system['memory']['total_bytes'], 1)) !!}
{!! $line('In use', Number::fileSize($system['memory']['used_bytes'], 1).' ('.$system['memory']['used_percent'].'%)') !!}
{!! $line('Available', Number::fileSize($system['memory']['free_bytes'], 1)) !!}

STORAGE
-------
@foreach ($system['drives'] as $drive)
{!! $line($drive['letter'].' '.($drive['label'] ?: 'Local Disk'), Number::fileSize($drive['free_bytes'], 1).' free of '.Number::fileSize($drive['total_bytes'], 1).' ('.$drive['used_percent'].'% used, '.$drive['file_system'].')') !!}
@endforeach
@foreach ($system['physical_disks'] as $disk)
{!! $line('Disk health: '.$disk['media_type'], $disk['name'].' - '.$disk['health']) !!}
@endforeach

DATE & TIME
-----------
{!! $line('Local time', $date($dateTime['local_time'])) !!}
{!! $line('Time zone', $dateTime['time_zone']['name']) !!}
{!! $line('Automatic sync', $dateTime['automatic_sync'] ? 'On ('.$dateTime['ntp_server'].')' : 'Off') !!}
{!! $line('Windows Time service', $dateTime['service']['status']) !!}
{!! $line('Last successful sync', $dateTime['last_sync'] ?? 'Unknown') !!}

NETWORK
-------
{!! $line('Internet', $internet['online'] ? 'Online, '.$internet['latency_ms'].' ms' : 'Offline') !!}
{!! $line('DNS', $internet['dns_working'] ? 'Working' : 'Not working') !!}
@foreach ($network['adapters'] as $adapter)

{!! $line('Adapter', $adapter['name'].' ('.$adapter['type'].') - '.$adapter['status']) !!}
{!! $line('  Description', $adapter['description']) !!}
{!! $line('  IP address', implode(', ', $adapter['ipv4_addresses']) ?: '-') !!}
{!! $line('  Default gateway', implode(', ', $adapter['gateways']) ?: '-') !!}
{!! $line('  DNS servers', implode(', ', $adapter['dns_servers']) ?: '-') !!}
{!! $line('  MAC address', $adapter['mac_address']) !!}
@endforeach

SECURITY
--------
@if ($security['defender']['available'])
{!! $line('Defender antivirus', $security['defender']['antivirus_enabled'] ? 'On' : 'Off') !!}
{!! $line('Real-time protection', $security['defender']['real_time_protection'] ? 'On' : 'Off') !!}
{!! $line('Definitions updated', $date($security['defender']['signatures_updated_at'])) !!}
@else
{!! $line('Defender', 'Unavailable: '.$security['defender']['error']) !!}
@endif
@foreach ($security['firewall']['profiles'] as $profile)
{!! $line('Firewall ('.$profile['name'].')', $profile['enabled'] ? 'On' : 'Off') !!}
@endforeach
{!! $line('Windows Update service', $security['windows_update']['service_status'].' ('.$security['windows_update']['service_start_type'].')') !!}
{!! $line('Last update check', $date($security['windows_update']['last_search_at'])) !!}
{!! $line('Last updates installed', $date($security['windows_update']['last_install_at'])) !!}
{!! $line('Restart required', $security['windows_update']['reboot_required'] ? 'Yes' : 'No') !!}

WINDOWS SERVICES
----------------
@foreach ($services as $service)
{!! $line($service['display_name'], $service['status'].' ('.($service['start_type'] ?? '-').')'.($service['healthy'] ? '' : '  <-- needs attention')) !!}
@endforeach

RECENT ACTIVITY
---------------
@forelse ($recentActivity as $activity)
{!! $activity->created_at->format('Y-m-d H:i') !!}  {!! str_pad($activity->status->label(), 11) !!} {!! $activity->description !!}{!! $activity->result ? ' - '.$activity->result : '' !!}
@empty
No activity recorded yet.
@endforelse
