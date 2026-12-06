# Internet connectivity test: ping public resolvers and resolve a well-known name.
. "$PSScriptRoot\_bootstrap.ps1"
. "$PSScriptRoot\_network.ps1"

try {
    Write-Result (Test-GuardianInternet)
} catch {
    Write-Failure "Connectivity test failed: $($_.Exception.Message)"
}
