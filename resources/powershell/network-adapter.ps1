# Enable, disable or restart one network adapter. Needs administrator rights (run through elevate.ps1).
param(
    [Parameter(Mandatory)] [string] $Name,
    [Parameter(Mandatory)] [ValidateSet('enable', 'disable', 'restart')] [string] $Action
)
. "$PSScriptRoot\_bootstrap.ps1"

try {
    # Exact match only: Get-NetAdapter -Name would treat wildcards as patterns.
    $adapter = Get-NetAdapter | Where-Object { $_.Name -ceq $Name } | Select-Object -First 1
    if (-not $adapter) {
        Write-Failure "Network adapter '$Name' was not found."
    }

    switch ($Action) {
        'enable' { Enable-NetAdapter -InputObject $adapter -Confirm:$false }
        'disable' { Disable-NetAdapter -InputObject $adapter -Confirm:$false }
        'restart' { Restart-NetAdapter -InputObject $adapter -Confirm:$false }
    }

    Start-Sleep -Seconds 2
    $after = Get-NetAdapter | Where-Object { $_.Name -ceq $Name } | Select-Object -First 1
    Write-Result ([ordered]@{ name = $Name; action = $Action; status = [string]$after.Status })
} catch {
    Write-Failure "Could not $Action adapter '$Name': $($_.Exception.Message)"
}
