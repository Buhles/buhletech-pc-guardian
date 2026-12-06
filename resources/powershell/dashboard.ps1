# Everything the dashboard shows, collected in one PowerShell start-up.
. "$PSScriptRoot\_bootstrap.ps1"
. "$PSScriptRoot\_system.ps1"
. "$PSScriptRoot\_network.ps1"

try {
    Write-Result ([ordered]@{
        system = Get-GuardianSystem
        internet = Test-GuardianInternet
        adapters = @(Get-GuardianAdapters | Where-Object { $_.type -ne 'Virtual' })
    })
} catch {
    Write-Failure "Could not read dashboard information: $($_.Exception.Message)"
}
