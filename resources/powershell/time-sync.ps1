# Synchronise the clock with the configured time source. Needs administrator rights (run through elevate.ps1).
. "$PSScriptRoot\_bootstrap.ps1"

try {
    $service = Get-Service -Name W32Time
    if ($service.StartType -eq 'Disabled') {
        Set-Service -Name W32Time -StartupType Manual
    }
    if ($service.Status -ne 'Running') {
        Start-Service -Name W32Time
        Start-Sleep -Seconds 2
    }

    $before = Get-Date
    $result = Invoke-Native w32tm.exe @('/resync', '/force')
    if ($result.exit_code -ne 0) {
        # A rediscover helps when the time source was lost after a power cut.
        Invoke-Native w32tm.exe @('/config', '/update') | Out-Null
        $result = Invoke-Native w32tm.exe @('/resync', '/rediscover')
        if ($result.exit_code -ne 0) {
            Write-Failure "Windows could not synchronise the time: $($result.output)"
        }
    }
    $output = $result.output

    Write-Result ([ordered]@{
        output = $output
        time_before = ConvertTo-IsoDate $before
        time_after = ConvertTo-IsoDate (Get-Date)
    })
} catch {
    Write-Failure "Time synchronisation failed: $($_.Exception.Message)"
}
