# Computer, Windows, CPU, memory, uptime, storage and disk health information.
. "$PSScriptRoot\_bootstrap.ps1"
. "$PSScriptRoot\_system.ps1"

try {
    Write-Result (Get-GuardianSystem -IncludeDiskHealth)
} catch {
    Write-Failure "Could not read system information: $($_.Exception.Message)"
}
