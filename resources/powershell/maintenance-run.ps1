# Runs SFC or DISM, streaming the tool's raw output into $LogFile (read live by the web page).
# Started by maintenance-start.ps1 with administrator rights.
param(
    [Parameter(Mandatory)] [ValidateSet('sfc', 'dism-check', 'dism-scan')] [string] $Task,
    [Parameter(Mandatory)] [string] $LogFile
)

$command = switch ($Task) {
    'sfc' { 'sfc.exe /scannow' }
    'dism-check' { 'DISM.exe /Online /Cleanup-Image /CheckHealth' }
    'dism-scan' { 'DISM.exe /Online /Cleanup-Image /ScanHealth' }
}

# cmd redirection writes output as it arrives, including the in-place progress percentages.
& cmd.exe /d /c "$command > `"$LogFile`" 2>&1"
$exitCode = $LASTEXITCODE

[System.IO.File]::WriteAllText("$LogFile.exit", [string]$exitCode)
