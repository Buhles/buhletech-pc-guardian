# Shared network helpers. Dot-source after _bootstrap.ps1.

function Get-GuardianAdapters {
    # CIM is used instead of Get-NetAdapter/Get-NetIPConfiguration: it is several seconds faster.
    $configurations = @{}
    foreach ($config in @(Get-CimInstance Win32_NetworkAdapterConfiguration)) {
        $configurations[[int]$config.Index] = $config
    }

    $statusNames = @{ 0 = 'Disconnected'; 1 = 'Connecting'; 2 = 'Up'; 3 = 'Disconnecting'; 4 = 'Hardware not present'; 5 = 'Hardware disabled'; 6 = 'Hardware malfunction'; 7 = 'Disconnected'; 8 = 'Authenticating'; 9 = 'Authentication succeeded'; 10 = 'Authentication failed'; 11 = 'Invalid address'; 12 = 'Credentials required' }

    return @(Get-CimInstance Win32_NetworkAdapter -Filter 'PhysicalAdapter = TRUE AND NetConnectionID IS NOT NULL' | Sort-Object NetConnectionID | ForEach-Object {
        $config = $configurations[[int]$_.Index]
        $description = "$($_.Name) $($_.AdapterType)"
        $type = if ($description -match 'Wireless|Wi-?Fi|802\.11|WLAN') { 'Wi-Fi' }
            elseif ($description -match 'Virtual|VPN|TAP|Hyper-V|Loopback|Bluetooth') { 'Virtual' }
            else { 'Ethernet' }

        $code = [int]$_.NetConnectionStatus
        $enabled = -not ($code -eq 0 -and -not $_.NetEnabled)
        $status = if (-not $enabled) { 'Disabled' } else { $statusNames[$code] }
        $addresses = @($config.IPAddress | Where-Object { $_ })

        [ordered]@{
            name = $_.NetConnectionID
            description = $_.Name
            type = $type
            status = $status
            enabled = $enabled
            mac_address = $_.MACAddress
            link_speed = if ($_.Speed -and $code -eq 2) { '{0:N0} Mbps' -f ([double]$_.Speed / 1e6) } else { $null }
            dhcp_enabled = [bool]$config.DHCPEnabled
            ipv4_addresses = @($addresses | Where-Object { $_ -notmatch ':' })
            ipv6_addresses = @($addresses | Where-Object { $_ -match ':' })
            gateways = @($config.DefaultIPGateway | Where-Object { $_ -and $_ -notmatch ':' })
            dns_servers = @($config.DNSServerSearchOrder | Where-Object { $_ })
        }
    })
}

function Test-GuardianPing {
    param([string] $Target, [int] $TimeoutMilliseconds = 1500)
    $ping = New-Object System.Net.NetworkInformation.Ping
    try {
        $reply = $ping.Send($Target, $TimeoutMilliseconds)
        return [ordered]@{
            success = $reply.Status -eq 'Success'
            status = [string]$reply.Status
            address = if ($reply.Address) { $reply.Address.ToString() } else { $null }
            latency_ms = if ($reply.Status -eq 'Success') { [int]$reply.RoundtripTime } else { $null }
        }
    } catch {
        $message = if ($_.Exception.InnerException) { $_.Exception.InnerException.Message } else { $_.Exception.Message }
        return [ordered]@{ success = $false; status = $message; address = $null; latency_ms = $null }
    } finally {
        $ping.Dispose()
    }
}

function Test-GuardianInternet {
    $hosts = @('1.1.1.1', '8.8.8.8')
    $checks = @($hosts | ForEach-Object { $result = Test-GuardianPing -Target $_; $result.target = $_; $result })
    $online = @($checks | Where-Object { $_.success }).Count -gt 0

    $dns = $false
    try {
        $dns = @([System.Net.Dns]::GetHostAddresses('www.msftconnecttest.com')).Count -gt 0
    } catch {
        $dns = $false
    }

    $latencies = @($checks | Where-Object { $_.success } | ForEach-Object { $_.latency_ms })
    return [ordered]@{
        online = $online
        dns_working = $dns
        latency_ms = if ($latencies.Count) { ($latencies | Measure-Object -Minimum).Minimum } else { $null }
        checks = $checks
    }
}
