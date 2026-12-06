# Deletes temporary files older than a day. 'windows' needs administrator rights (run through elevate.ps1).
param(
    [Parameter(Mandatory)] [ValidateSet('user', 'windows')] [string] $Location
)
. "$PSScriptRoot\_bootstrap.ps1"

try {
    $folder = if ($Location -eq 'user') { [System.IO.Path]::GetTempPath() } else { Join-Path $env:SystemRoot 'Temp' }
    $cutoff = (Get-Date).AddDays(-1)
    $deleted = 0
    $skipped = 0
    $freedBytes = [int64]0

    $files = @(Get-ChildItem -LiteralPath $folder -File -Recurse -Force -ErrorAction SilentlyContinue |
        Where-Object { $_.LastWriteTime -lt $cutoff })

    foreach ($file in $files) {
        try {
            $size = $file.Length
            Remove-Item -LiteralPath $file.FullName -Force -ErrorAction Stop
            $deleted++
            $freedBytes += $size
        } catch {
            # Files in use by a running program stay where they are.
            $skipped++
        }
    }

    # Remove folders that are now empty, deepest first.
    Get-ChildItem -LiteralPath $folder -Directory -Recurse -Force -ErrorAction SilentlyContinue |
        Sort-Object { $_.FullName.Length } -Descending |
        Where-Object { -not (Get-ChildItem -LiteralPath $_.FullName -Force -ErrorAction SilentlyContinue) } |
        ForEach-Object { Remove-Item -LiteralPath $_.FullName -Force -ErrorAction SilentlyContinue }

    Write-Result ([ordered]@{
        location = $Location
        folder = $folder
        deleted_files = $deleted
        skipped_files = $skipped
        freed_bytes = $freedBytes
    })
} catch {
    Write-Failure "Temporary file cleanup failed: $($_.Exception.Message)"
}
