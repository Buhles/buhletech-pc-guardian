# Restart, shut down, sleep or hibernate. Restart and shutdown wait $DelaySeconds so they can be cancelled.
param(
    [Parameter(Mandatory)] [ValidateSet('restart', 'shutdown', 'sleep', 'hibernate', 'cancel')] [string] $Action,
    [ValidateRange(5, 600)] [int] $DelaySeconds = 30
)
. "$PSScriptRoot\_bootstrap.ps1"

try {
    $comment = 'Requested from BuhleTech PC Guardian'

    $result = $null
    switch ($Action) {
        'restart' { $result = Invoke-Native shutdown.exe @('/r', '/t', "$DelaySeconds", '/c', $comment) }
        'shutdown' { $result = Invoke-Native shutdown.exe @('/s', '/t', "$DelaySeconds", '/c', $comment) }
        'cancel' {
            $result = Invoke-Native shutdown.exe @('/a')
            if ($result.exit_code -ne 0) { Write-Failure 'There is no scheduled restart or shutdown to cancel.' }
        }
        { $_ -in 'sleep', 'hibernate' } {
            # Detached and delayed, so the web page receives its answer before the computer suspends.
            $state = if ($Action -eq 'sleep') { 'Suspend' } else { 'Hibernate' }
            $command = "Start-Sleep -Seconds 3; Add-Type -AssemblyName System.Windows.Forms; [System.Windows.Forms.Application]::SetSuspendState('$state', `$false, `$false) | Out-Null"
            Start-Process -FilePath powershell.exe -WindowStyle Hidden -ArgumentList @('-NoProfile', '-Command', $command)
        }
    }

    if ($result -and $result.exit_code -ne 0) {
        Write-Failure "Windows refused the $Action request: $($result.output)"
    }

    Write-Result ([ordered]@{ action = $Action; delay_seconds = if ($Action -in 'restart', 'shutdown') { $DelaySeconds } else { 3 } })
} catch {
    Write-Failure "Power action '$Action' failed: $($_.Exception.Message)"
}
