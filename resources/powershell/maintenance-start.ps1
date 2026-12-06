# Starts a long maintenance task (SFC or DISM) in its own elevated window-less process and returns at once.
# Progress is written to $LogFile; the exit code goes to "$LogFile.exit" when the task ends.
param(
    [Parameter(Mandatory)] [ValidateSet('sfc', 'dism-check', 'dism-scan')] [string] $Task,
    [Parameter(Mandatory)] [string] $LogFile
)
. "$PSScriptRoot\_bootstrap.ps1"

try {
    $folder = Split-Path -Parent $LogFile
    if (-not (Test-Path -LiteralPath $folder)) { New-Item -ItemType Directory -Path $folder | Out-Null }

    $arguments = @('-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', "`"$PSScriptRoot\maintenance-run.ps1`"", '-Task', $Task, '-LogFile', "`"$LogFile`"")
    $options = @{ FilePath = 'powershell.exe'; WindowStyle = 'Hidden'; ArgumentList = $arguments }
    if (-not (Test-IsAdministrator)) { $options.Verb = 'RunAs' }

    try {
        Start-Process @options
    } catch {
        Write-Failure 'Administrator permission was not given, so the task did not start.'
    }

    Write-Result ([ordered]@{ task = $Task; log_file = $LogFile; started = $true })
} catch {
    Write-Failure "Could not start $($Task): $($_.Exception.Message)"
}
