# Shared system helpers. Dot-source after _bootstrap.ps1.

function Get-GuardianSystem {
    param([switch] $IncludeDiskHealth)

    $os = Get-CimInstance Win32_OperatingSystem
    $computer = Get-CimInstance Win32_ComputerSystem
    $processors = @(Get-CimInstance Win32_Processor)
    $cpu = $processors[0]
    $load = ($processors | Measure-Object -Property LoadPercentage -Average).Average

    $physicalDisks = @()
    if ($IncludeDiskHealth) {
        try {
            $physicalDisks = @(Get-PhysicalDisk | ForEach-Object {
                [ordered]@{
                    name = $_.FriendlyName
                    media_type = [string]$_.MediaType
                    health = [string]$_.HealthStatus
                    operational_status = [string]$_.OperationalStatus
                    size_bytes = [int64]$_.Size
                }
            })
        } catch {
            # Disk health is not reported on every system.
        }
    }

    $drives = @(Get-CimInstance Win32_LogicalDisk -Filter 'DriveType = 3' | ForEach-Object {
        $used = [int64]$_.Size - [int64]$_.FreeSpace
        [ordered]@{
            letter = $_.DeviceID
            label = $_.VolumeName
            file_system = $_.FileSystem
            total_bytes = [int64]$_.Size
            used_bytes = $used
            free_bytes = [int64]$_.FreeSpace
            used_percent = if ($_.Size -gt 0) { [math]::Round($used / $_.Size * 100, 1) } else { 0 }
        }
    })

    $totalMemory = [int64]$os.TotalVisibleMemorySize * 1KB
    $freeMemory = [int64]$os.FreePhysicalMemory * 1KB
    $uptime = (Get-Date) - $os.LastBootUpTime

    return [ordered]@{
        computer_name = $env:COMPUTERNAME
        manufacturer = $computer.Manufacturer
        model = $computer.Model
        windows = [ordered]@{
            edition = $os.Caption
            version = (Get-ItemProperty 'HKLM:\SOFTWARE\Microsoft\Windows NT\CurrentVersion' -ErrorAction SilentlyContinue).DisplayVersion
            build = $os.BuildNumber
            architecture = $os.OSArchitecture
            installed_at = ConvertTo-IsoDate $os.InstallDate
        }
        cpu = [ordered]@{
            name = $cpu.Name.Trim()
            manufacturer = $cpu.Manufacturer
            cores = ($processors | Measure-Object -Property NumberOfCores -Sum).Sum
            logical_processors = ($processors | Measure-Object -Property NumberOfLogicalProcessors -Sum).Sum
            max_clock_mhz = $cpu.MaxClockSpeed
            current_clock_mhz = $cpu.CurrentClockSpeed
            load_percent = [math]::Round([double]$load, 0)
        }
        memory = [ordered]@{
            total_bytes = $totalMemory
            used_bytes = $totalMemory - $freeMemory
            free_bytes = $freeMemory
            used_percent = [math]::Round(($totalMemory - $freeMemory) / $totalMemory * 100, 1)
        }
        uptime = [ordered]@{
            booted_at = ConvertTo-IsoDate $os.LastBootUpTime
            seconds = [int64]$uptime.TotalSeconds
        }
        local_time = ConvertTo-IsoDate (Get-Date)
        drives = $drives
        physical_disks = $physicalDisks
    }
}
