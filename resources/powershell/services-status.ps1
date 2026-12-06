# Status of the Windows services this computer relies on.
. "$PSScriptRoot\_bootstrap.ps1"

$important = [ordered]@{
    'W32Time' = 'Keeps the clock correct'
    'wuauserv' = 'Downloads and installs Windows updates'
    'WinDefend' = 'Microsoft Defender Antivirus'
    'mpssvc' = 'Windows Firewall'
    'Dhcp' = 'Gets IP addresses from the router'
    'Dnscache' = 'Resolves website names'
    'NlaSvc' = 'Detects network connections'
    'WlanSvc' = 'Wi-Fi connections'
    'BITS' = 'Background downloads for updates'
    'EventLog' = 'Records system events'
    'Spooler' = 'Printing'
    'LanmanWorkstation' = 'Network file and printer sharing'
    'Winmgmt' = 'System information (WMI)'
    'Power' = 'Power management'
}

try {
    $cimServices = @{}
    $filter = ($important.Keys | ForEach-Object { "Name = '$_'" }) -join ' OR '
    foreach ($service in @(Get-CimInstance Win32_Service -Filter $filter)) {
        $cimServices[$service.Name] = $service
    }

    Write-Result ([ordered]@{
        services = @($important.Keys | ForEach-Object {
            $service = $cimServices[$_]
            [ordered]@{
                name = $_
                display_name = if ($service) { $service.DisplayName } else { $_ }
                purpose = $important[$_]
                installed = [bool]$service
                status = if ($service) { $service.State } else { 'Not installed' }
                start_type = if ($service) { $service.StartMode } else { $null }
                healthy = (-not $service) -or $service.State -eq 'Running' -or $service.StartMode -in 'Manual', 'Disabled'
            }
        })
    })
} catch {
    Write-Failure "Could not read service status: $($_.Exception.Message)"
}
