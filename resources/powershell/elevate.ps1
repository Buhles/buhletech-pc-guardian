# Runs one of the Guardian scripts with administrator rights.
# If this process is not elevated, Windows shows a UAC prompt and the script re-runs itself elevated,
# handing the result back through a temporary file. Only scripts in this folder can be named.
param(
    [Parameter(Mandatory)] [ValidatePattern('^[a-z0-9-]+\.ps1$')] [string] $Script,
    [string] $ArgumentsBase64 = '',
    [string] $OutputFile = ''
)
. "$PSScriptRoot\_bootstrap.ps1"

$scriptPath = Join-Path $PSScriptRoot $Script
if (-not (Test-Path -LiteralPath $scriptPath)) {
    Write-Failure "Unknown script '$Script'."
}

if (Test-IsAdministrator) {
    $parameters = @{}
    if ($ArgumentsBase64) {
        $json = [System.Text.Encoding]::UTF8.GetString([Convert]::FromBase64String($ArgumentsBase64))
        foreach ($property in ($json | ConvertFrom-Json).PSObject.Properties) {
            $parameters[$property.Name] = $property.Value
        }
    }

    $global:GuardianFailure = $null
    $global:LASTEXITCODE = 0
    $output = (& $scriptPath @parameters 2>$null | Out-String).Trim()
    $exitCode = $LASTEXITCODE

    if ($OutputFile) {
        $payload = [ordered]@{ exit_code = $exitCode; output = $output; error = $global:GuardianFailure } | ConvertTo-Json -Compress
        [System.IO.File]::WriteAllText($OutputFile, $payload, [System.Text.Encoding]::UTF8)
        exit 0
    }

    if ($exitCode -ne 0) { Write-Failure ([string]$global:GuardianFailure) }
    Write-Output $output
    exit 0
}

$resultFile = [System.IO.Path]::GetTempFileName()
try {
    $arguments = @('-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', "`"$PSCommandPath`"", '-Script', $Script)
    if ($ArgumentsBase64) { $arguments += @('-ArgumentsBase64', $ArgumentsBase64) }
    $arguments += @('-OutputFile', "`"$resultFile`"")

    try {
        Start-Process -FilePath powershell.exe -Verb RunAs -WindowStyle Hidden -Wait -ArgumentList $arguments
    } catch {
        Write-Failure 'Administrator permission was not given, so nothing was changed.'
    }

    $raw = [System.IO.File]::ReadAllText($resultFile, [System.Text.Encoding]::UTF8)
    if (-not $raw.Trim()) {
        Write-Failure 'The administrator task ended without reporting a result.'
    }

    $result = $raw | ConvertFrom-Json
    if ($result.exit_code -ne 0) {
        Write-Failure ([string]$result.error)
    }
    Write-Output $result.output
    exit 0
} finally {
    Remove-Item -LiteralPath $resultFile -Force -ErrorAction SilentlyContinue
}
