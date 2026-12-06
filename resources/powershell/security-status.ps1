# Windows Defender, Windows Firewall and Windows Update status.
. "$PSScriptRoot\_bootstrap.ps1"

function Get-DefenderStatus {
    try {
        $status = Get-MpComputerStatus
        return [ordered]@{
            available = $true
            antivirus_enabled = [bool]$status.AntivirusEnabled
            real_time_protection = [bool]$status.RealTimeProtectionEnabled
            signatures_updated_at = ConvertTo-IsoDate $status.AntivirusSignatureLastUpdated
            signatures_age_days = [int]$status.AntivirusSignatureAge
            last_quick_scan_at = ConvertTo-IsoDate $status.QuickScanEndTime
            last_full_scan_at = ConvertTo-IsoDate $status.FullScanEndTime
            error = $null
        }
    } catch {
        return [ordered]@{ available = $false; error = $_.Exception.Message }
    }
}

function Get-FirewallStatus {
    try {
        return [ordered]@{
            available = $true
            profiles = @(Get-NetFirewallProfile | ForEach-Object {
                [ordered]@{ name = $_.Name; enabled = [bool]$_.Enabled }
            })
            error = $null
        }
    } catch {
        return [ordered]@{ available = $false; profiles = @(); error = $_.Exception.Message }
    }
}

function Get-UpdateStatus {
    $service = Get-Service -Name wuauserv -ErrorAction SilentlyContinue
    $lastHotfix = Get-CimInstance Win32_QuickFixEngineering -ErrorAction SilentlyContinue |
        Where-Object { $_.InstalledOn } | Sort-Object InstalledOn -Descending | Select-Object -First 1

    $lastSearch = $null
    $lastInstall = $null
    try {
        $results = (New-Object -ComObject Microsoft.Update.AutoUpdate).Results
        $lastSearch = ConvertTo-IsoDate $results.LastSearchSuccessDate
        $lastInstall = ConvertTo-IsoDate $results.LastInstallationSuccessDate
    } catch {
        # The Windows Update API is not always available (for example when the service is disabled).
    }

    $rebootRequired = Test-Path 'HKLM:\SOFTWARE\Microsoft\Windows\CurrentVersion\WindowsUpdate\Auto Update\RebootRequired'

    return [ordered]@{
        service_status = if ($service) { [string]$service.Status } else { 'Not installed' }
        service_start_type = if ($service) { [string]$service.StartType } else { $null }
        last_search_at = $lastSearch
        last_install_at = $lastInstall
        last_hotfix = if ($lastHotfix) { [ordered]@{ id = $lastHotfix.HotFixID; installed_on = ConvertTo-IsoDate $lastHotfix.InstalledOn } } else { $null }
        reboot_required = $rebootRequired
    }
}

try {
    Write-Result ([ordered]@{
        defender = Get-DefenderStatus
        firewall = Get-FirewallStatus
        windows_update = Get-UpdateStatus
    })
} catch {
    Write-Failure "Could not read security status: $($_.Exception.Message)"
}
