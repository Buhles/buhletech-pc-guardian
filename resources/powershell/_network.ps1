# Shared network helpers. Dot-source after _bootstrap.ps1.

function Get-GuardianAdapters {
    # CIM is used instead of Get-NetAdapter/Get-NetIPConfiguration: it is several seconds faster.
    $configurations = @{}
    foreach ($config in @(Get-CimInstance Win32_NetworkAdapterConfiguration)) {
        $configurations[[int]$config.Index] = $config
    }

    # Reading the Wi-Fi switch is extra information: the adapter list must still load if it fails.
    $wifiRadios = @()
    try { $wifiRadios = Get-GuardianWifiRadios } catch { }

    $statusNames = @{ 0 = 'Disconnected'; 1 = 'Connecting'; 2 = 'Up'; 3 = 'Disconnecting'; 4 = 'Hardware not present'; 5 = 'Hardware disabled'; 6 = 'Hardware malfunction'; 7 = 'Disconnected'; 8 = 'Authenticating'; 9 = 'Authentication succeeded'; 10 = 'Authentication failed'; 11 = 'Invalid address'; 12 = 'Credentials required' }

    return @(Get-CimInstance Win32_NetworkAdapter -Filter 'PhysicalAdapter = TRUE AND NetConnectionID IS NOT NULL' | Sort-Object NetConnectionID | ForEach-Object {
        $config = $configurations[[int]$_.Index]
        $description = "$($_.Name) $($_.AdapterType)"
        $type = if ($description -match 'Wireless|Wi-?Fi|802\.11|WLAN') { 'Wi-Fi' }
            elseif ($description -match 'Virtual|VPN|TAP|Hyper-V|Loopback|Bluetooth') { 'Virtual' }
            else { 'Ethernet' }

        $code = [int]$_.NetConnectionStatus
        $enabled = -not ($code -eq 0 -and -not $_.NetEnabled)
        $radio = if ($type -eq 'Wi-Fi') { Find-GuardianWifiRadio -Radios $wifiRadios -AdapterName $_.NetConnectionID } else { $null }
        $wifiRadio = switch ([string]$radio.State) { 'On' { 'on' } 'Off' { 'off' } default { $null } }
        $status = if (-not $enabled) { 'Disabled' } elseif ($wifiRadio -eq 'off') { 'Wi-Fi turned off' } else { $statusNames[$code] }
        $addresses = @($config.IPAddress | Where-Object { $_ })

        [ordered]@{
            name = $_.NetConnectionID
            description = $_.Name
            type = $type
            status = $status
            enabled = $enabled
            wifi_radio = $wifiRadio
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

function Wait-GuardianAsync {
    # Waits for a Windows Runtime async operation (IAsyncOperation<T>) and returns its result.
    param([Parameter(Mandatory)] $Operation, [Parameter(Mandatory)] [Type] $ResultType)
    $asTask = [System.WindowsRuntimeSystemExtensions].GetMethods() | Where-Object {
        $_.Name -eq 'AsTask' -and $_.GetParameters().Count -eq 1 -and $_.GetParameters()[0].ParameterType.Name -eq 'IAsyncOperation`1'
    } | Select-Object -First 1
    $task = $asTask.MakeGenericMethod($ResultType).Invoke($null, @($Operation))
    if (-not $task.Wait(10000)) { throw 'Windows did not answer within 10 seconds.' }
    return $task.Result
}

function Get-GuardianWifiRadios {
    # The Wi-Fi switch in Windows Quick Settings is a "radio". It is separate from enabling the adapter:
    # an enabled adapter with its radio off stays disconnected.
    Add-Type -AssemblyName System.Runtime.WindowsRuntime
    [Windows.Devices.Radios.Radio, Windows.System.Devices, ContentType = WindowsRuntime] | Out-Null
    $radios = Wait-GuardianAsync ([Windows.Devices.Radios.Radio]::GetRadiosAsync()) ([System.Collections.Generic.IReadOnlyList[Windows.Devices.Radios.Radio]])
    return @($radios | Where-Object { [string]$_.Kind -eq 'WiFi' })
}

function Find-GuardianWifiRadio {
    # Radios are named after their adapter ("Wi-Fi", "Wi-Fi 2"). With a single Wi-Fi radio, that one is used.
    param([object[]] $Radios = @(), [string] $AdapterName)
    $match = @($Radios | Where-Object { $_.Name -ceq $AdapterName })
    if ($match.Count -eq 0 -and $Radios.Count -eq 1) { $match = $Radios }
    return $match | Select-Object -First 1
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
