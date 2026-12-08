# Turns the Wi-Fi switch (the radio, as in Windows Quick Settings) of one Wi-Fi adapter on or off.
# This is separate from enabling the adapter. Runs as the current user; no administrator rights needed.
param(
    [Parameter(Mandatory)] [string] $Name,
    [Parameter(Mandatory)] [ValidateSet('on', 'off')] [string] $State
)
. "$PSScriptRoot\_bootstrap.ps1"
. "$PSScriptRoot\_network.ps1"

try {
    # Exact match only: Get-NetAdapter -Name would treat wildcards as patterns.
    $adapter = Get-NetAdapter | Where-Object { $_.Name -ceq $Name } | Select-Object -First 1
    if (-not $adapter) { Write-Failure "Network adapter '$Name' was not found." }
    if ($adapter.AdminStatus -ne 'Up') { Write-Failure "Adapter '$Name' is disabled. Enable it first." }

    $radio = Find-GuardianWifiRadio -Radios (Get-GuardianWifiRadios) -AdapterName $Name
    if (-not $radio) { Write-Failure "No Wi-Fi switch was found for '$Name'." }

    $access = Wait-GuardianAsync ([Windows.Devices.Radios.Radio]::RequestAccessAsync()) ([Windows.Devices.Radios.RadioAccessStatus])
    if ([string]$access -ne 'Allowed') {
        Write-Failure "Windows did not allow changing the Wi-Fi switch ($access). Check that Airplane mode is off."
    }

    $target = if ($State -eq 'on') { [Windows.Devices.Radios.RadioState]::On } else { [Windows.Devices.Radios.RadioState]::Off }
    $changed = Wait-GuardianAsync ($radio.SetStateAsync($target)) ([Windows.Devices.Radios.RadioAccessStatus])
    if ([string]$changed -ne 'Allowed') { Write-Failure "Windows refused to turn Wi-Fi $State ($changed)." }

    # After the radio comes on, Windows needs a few seconds to join a saved network.
    for ($second = 0; $second -lt 15; $second++) {
        Start-Sleep -Seconds 1
        $status = [string](Get-NetAdapter | Where-Object { $_.Name -ceq $Name } | Select-Object -First 1).Status
        if ($State -eq 'off' -or $status -eq 'Up') { break }
    }

    Write-Result ([ordered]@{ name = $Name; state = $State; status = $status })
} catch {
    Write-Failure "Could not turn Wi-Fi $State for '$Name': $($_.Exception.Message)"
}
