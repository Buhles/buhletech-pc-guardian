# Network adapters with their IP, gateway and DNS configuration.
. "$PSScriptRoot\_bootstrap.ps1"
. "$PSScriptRoot\_network.ps1"

try {
    Write-Result ([ordered]@{ adapters = Get-GuardianAdapters })
} catch {
    Write-Failure "Could not read network information: $($_.Exception.Message)"
}
