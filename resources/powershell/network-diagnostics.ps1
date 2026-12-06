# Step-by-step network check: adapter, gateway, internet and name resolution.
. "$PSScriptRoot\_bootstrap.ps1"
. "$PSScriptRoot\_network.ps1"

try {
    $steps = @()
    $connected = @(Get-GuardianAdapters | Where-Object { $_.status -eq 'Up' -and $_.type -ne 'Virtual' })
    $steps += [ordered]@{
        name = 'Connected network adapter'
        passed = $connected.Count -gt 0
        detail = if ($connected.Count) { ($connected | ForEach-Object { "$($_.name) ($($_.type))" }) -join ', ' } else { 'No Wi-Fi or Ethernet adapter is connected.' }
    }

    $gateway = @($connected | ForEach-Object { $_.gateways } | Where-Object { $_ }) | Select-Object -First 1
    if ($gateway) {
        $ping = Test-GuardianPing -Target $gateway
        $steps += [ordered]@{
            name = 'Router (default gateway)'
            passed = $ping.success
            detail = if ($ping.success) { "$gateway answered in $($ping.latency_ms) ms" } else { "$gateway did not answer: $($ping.status)" }
        }
    } else {
        $steps += [ordered]@{ name = 'Router (default gateway)'; passed = $false; detail = 'No default gateway is configured.' }
    }

    $internet = Test-GuardianInternet
    $steps += [ordered]@{
        name = 'Internet reachability'
        passed = $internet.online
        detail = if ($internet.online) { "Public servers answered in $($internet.latency_ms) ms" } else { 'Public servers (1.1.1.1, 8.8.8.8) did not answer.' }
    }
    $steps += [ordered]@{
        name = 'Name resolution (DNS)'
        passed = $internet.dns_working
        detail = if ($internet.dns_working) { 'Website names resolve correctly.' } else { 'Website names could not be resolved.' }
    }

    $failed = @($steps | Where-Object { -not $_.passed })
    $advice = if (-not $failed.Count) { 'Everything looks healthy.' }
        elseif (-not $steps[0].passed) { 'Connect to Wi-Fi or plug in the network cable, then run the check again.' }
        elseif (-not $steps[1].passed) { 'The router is not answering. Restart the router or the network adapter.' }
        elseif (-not $steps[2].passed) { 'The router works but the internet does not. Check the router or contact your internet provider.' }
        else { 'The internet works but names do not resolve. Restart the network adapter or check the DNS settings.' }

    Write-Result ([ordered]@{ passed = $failed.Count -eq 0; advice = $advice; steps = $steps })
} catch {
    Write-Failure "Network diagnostics failed: $($_.Exception.Message)"
}
