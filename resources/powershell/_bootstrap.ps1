# Shared setup for every BuhleTech PC Guardian script.
# Dot-source it first: . "$PSScriptRoot\_bootstrap.ps1"
# Contract: a script prints exactly one JSON document on success (exit 0),
# or writes an error message to stderr and exits 1.

$ErrorActionPreference = 'Stop'
$ProgressPreference = 'SilentlyContinue'
[Console]::OutputEncoding = [System.Text.Encoding]::UTF8

function Write-Result {
    param([Parameter(Mandatory)] $Data)
    Write-Output ($Data | ConvertTo-Json -Depth 8 -Compress)
    exit 0
}

function Write-Failure {
    param([Parameter(Mandatory)] [string] $Message)
    # Kept in a global as well, so elevate.ps1 can report it when it runs a script in-process.
    $global:GuardianFailure = $Message
    [Console]::Error.Write($Message)
    exit 1
}

function Test-IsAdministrator {
    $principal = [Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()
    return $principal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
}

function ConvertTo-IsoDate {
    param($Date)
    if ($null -eq $Date) { return $null }
    return ([datetime]$Date).ToString('yyyy-MM-ddTHH:mm:sszzz')
}

function Invoke-Native {
    # Runs an external program and returns its combined output and exit code.
    # Windows PowerShell 5.1 turns native stderr into terminating errors under 'Stop', so relax it here.
    param(
        [Parameter(Mandatory)] [string] $FilePath,
        [string[]] $Arguments = @()
    )
    $ErrorActionPreference = 'Continue'
    $output = & $FilePath @Arguments 2>&1 | ForEach-Object { "$_" }
    return [pscustomobject]@{
        output = (@($output) -join "`n").Trim()
        lines = @($output)
        exit_code = $LASTEXITCODE
    }
}
