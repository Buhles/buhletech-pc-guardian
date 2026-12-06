# Ping a host a few times and report latency.
param(
    [Parameter(Mandatory)]
    [ValidatePattern('^[A-Za-z0-9][A-Za-z0-9\.\-:]{0,252}$')]
    [string] $Target,

    [ValidateRange(1, 10)]
    [int] $Count = 4
)
. "$PSScriptRoot\_bootstrap.ps1"
. "$PSScriptRoot\_network.ps1"

try {
    $replies = @(1..$Count | ForEach-Object {
        $reply = Test-GuardianPing -Target $Target -TimeoutMilliseconds 2000
        if ($_ -lt $Count) { Start-Sleep -Milliseconds 250 }
        $reply
    })
    $successful = @($replies | Where-Object { $_.success })
    $latencies = @($successful | ForEach-Object { $_.latency_ms })

    Write-Result ([ordered]@{
        target = $Target
        sent = $Count
        received = $successful.Count
        loss_percent = [math]::Round(($Count - $successful.Count) / $Count * 100, 0)
        min_ms = if ($latencies.Count) { ($latencies | Measure-Object -Minimum).Minimum } else { $null }
        avg_ms = if ($latencies.Count) { [math]::Round(($latencies | Measure-Object -Average).Average, 0) } else { $null }
        max_ms = if ($latencies.Count) { ($latencies | Measure-Object -Maximum).Maximum } else { $null }
        replies = $replies
    })
} catch {
    Write-Failure "Ping failed: $($_.Exception.Message)"
}
