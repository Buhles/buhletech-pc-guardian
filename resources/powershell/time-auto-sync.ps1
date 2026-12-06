# Turn automatic time synchronisation on or off. Needs administrator rights (run through elevate.ps1).
param(
    [Parameter(Mandatory)] [ValidateSet('on', 'off')] [string] $State
)
. "$PSScriptRoot\_bootstrap.ps1"

try {
    $parameters = 'HKLM:\SYSTEM\CurrentControlSet\Services\W32Time\Parameters'

    if ($State -eq 'on') {
        Set-ItemProperty -Path $parameters -Name Type -Value 'NTP'
        Set-Service -Name W32Time -StartupType Automatic
        if ((Get-Service -Name W32Time).Status -ne 'Running') { Start-Service -Name W32Time }
        Invoke-Native w32tm.exe @('/config', '/update') | Out-Null
        Invoke-Native w32tm.exe @('/resync', '/nowait') | Out-Null
    } else {
        Set-ItemProperty -Path $parameters -Name Type -Value 'NoSync'
        if ((Get-Service -Name W32Time).Status -eq 'Running') { Invoke-Native w32tm.exe @('/config', '/update') | Out-Null }
    }

    Write-Result ([ordered]@{
        automatic_sync = $State -eq 'on'
        sync_type = (Get-ItemProperty -Path $parameters).Type
    })
} catch {
    Write-Failure "Could not change automatic time synchronisation: $($_.Exception.Message)"
}
