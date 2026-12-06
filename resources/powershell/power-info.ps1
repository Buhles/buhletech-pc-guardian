# Sleep and hibernation support, the active power plan and battery state.
. "$PSScriptRoot\_bootstrap.ps1"

try {
    Add-Type -AssemblyName System.Windows.Forms

    # powercfg /a lists "available" states first, then "not available" ones with a reason.
    $available = @()
    $unavailableText = ''
    $section = ''
    foreach ($line in (Invoke-Native powercfg.exe @('/a')).lines) {
        if ($section -eq 'unavailable') { $unavailableText += "$line`n" }
        if ($line -match 'are available on this system') { $section = 'available'; continue }
        if ($line -match 'are not available on this system') { $section = 'unavailable'; continue }
        if ($section -eq 'available' -and $line -match '^\s{4}(\S.*)$') { $available += $Matches[1].Trim() }
    }
    $sleepSupported = @($available | Where-Object { $_ -match 'Standby' }).Count -gt 0
    $hibernateEnabled = @($available | Where-Object { $_ -match '^Hibernate' }).Count -gt 0
    $hibernateSupported = $hibernateEnabled -or ($unavailableText -match 'Hibernation has not been enabled')

    $plan = $null
    $activeScheme = (Invoke-Native powercfg.exe @('/getactivescheme')).output
    if ($activeScheme -match '\(([^)]+)\)') { $plan = $Matches[1] }

    $status = [System.Windows.Forms.SystemInformation]::PowerStatus
    $batteries = @(Get-CimInstance Win32_Battery -ErrorAction SilentlyContinue)

    Write-Result ([ordered]@{
        sleep_supported = $sleepSupported
        hibernate_supported = $hibernateSupported
        hibernate_enabled = $hibernateEnabled
        available_states = $available
        power_plan = $plan
        power_source = [string]$status.PowerLineStatus
        battery = if ($batteries.Count) {
            [ordered]@{
                percent = [int]($status.BatteryLifePercent * 100)
                charging = $status.BatteryChargeStatus.ToString() -match 'Charging'
                minutes_remaining = if ($status.BatteryLifeRemaining -gt 0) { [int]($status.BatteryLifeRemaining / 60) } else { $null }
            }
        } else { $null }
    })
} catch {
    Write-Failure "Could not read power information: $($_.Exception.Message)"
}
