# Current date/time, time zone, Windows Time service and synchronisation settings.
. "$PSScriptRoot\_bootstrap.ps1"

try {
    $timeZone = Get-TimeZone
    $service = Get-Service -Name W32Time -ErrorAction SilentlyContinue
    $startType = if ($service) { (Get-CimInstance Win32_Service -Filter "Name = 'W32Time'").StartMode } else { $null }
    $parameters = Get-ItemProperty 'HKLM:\SYSTEM\CurrentControlSet\Services\W32Time\Parameters' -ErrorAction SilentlyContinue
    $syncType = if ($parameters) { [string]$parameters.Type } else { 'NoSync' }

    # w32tm only answers while the service runs. Its labels are English on English Windows.
    $source = $null
    $lastSync = $null
    if ($service -and $service.Status -eq 'Running') {
        $status = Invoke-Native w32tm.exe @('/query', '/status')
        foreach ($line in $status.lines) {
            if ($line -match '^\s*Source:\s*(.+)$') { $source = $Matches[1].Trim() }
            if ($line -match '^\s*Last Successful Sync Time:\s*(.+)$') { $lastSync = $Matches[1].Trim() }
        }
    }

    Write-Result ([ordered]@{
        local_time = ConvertTo-IsoDate (Get-Date)
        utc_time = (Get-Date).ToUniversalTime().ToString('yyyy-MM-ddTHH:mm:ssZ')
        time_zone = [ordered]@{
            id = $timeZone.Id
            name = $timeZone.DisplayName
            utc_offset = $timeZone.BaseUtcOffset.ToString()
            daylight_saving = [bool]$timeZone.SupportsDaylightSavingTime
        }
        automatic_sync = $syncType -ne 'NoSync'
        sync_type = $syncType
        ntp_server = if ($parameters) { [string]$parameters.NtpServer } else { $null }
        service = [ordered]@{
            installed = [bool]$service
            status = if ($service) { [string]$service.Status } else { 'Not installed' }
            start_type = $startType
        }
        source = $source
        last_sync = $lastSync
    })
} catch {
    Write-Failure "Could not read date and time information: $($_.Exception.Message)"
}
