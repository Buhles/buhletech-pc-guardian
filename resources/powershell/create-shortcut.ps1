# Creates a shortcut to guardian.bat on the desktop, or in the Startup folder so it starts at sign-in.
param(
    [Parameter(Mandatory)] [ValidateSet('desktop', 'startup')] [string] $Location,
    [Parameter(Mandatory)] [string] $Target
)
. "$PSScriptRoot\_bootstrap.ps1"

try {
    if (-not (Test-Path -LiteralPath $Target)) { Write-Failure "Launcher '$Target' was not found." }

    $shell = New-Object -ComObject WScript.Shell
    $folder = if ($Location -eq 'desktop') { [Environment]::GetFolderPath('Desktop') } else { [Environment]::GetFolderPath('Startup') }
    $path = Join-Path $folder 'BuhleTech PC Guardian.lnk'

    $shortcut = $shell.CreateShortcut($path)
    $shortcut.TargetPath = $Target
    $shortcut.WorkingDirectory = Split-Path -Parent $Target
    $shortcut.Description = 'BuhleTech PC Guardian - local Windows management dashboard'
    $shortcut.IconLocation = "$env:SystemRoot\System32\imageres.dll,109"
    if ($Location -eq 'startup') {
        $shortcut.Arguments = '/background'
        $shortcut.WindowStyle = 7
    }
    $shortcut.Save()

    Write-Result ([ordered]@{ location = $Location; path = $path })
} catch {
    Write-Failure "Could not create the shortcut: $($_.Exception.Message)"
}
