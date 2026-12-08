# BuhleTech PC Guardian — Documentation

BuhleTech PC Guardian is a local Windows management dashboard. It is a Laravel 12 app that runs on
`http://127.0.0.1:8000` (this computer only) and opens in its own window from a desktop icon, like a
desktop app.

## Start here

| I want to…                                              | Read                                     |
|---------------------------------------------------------|------------------------------------------|
| Update my **home PC** with the work done at work        | [home-pc.md](home-pc.md)                 |
| Set the project up on a **new PC** (fresh clone)        | [setup-new-pc.md](setup-new-pc.md)       |
| Understand the **desktop icon / app window**            | [desktop-app.md](desktop-app.md)         |
| Work on the code (tests, styles, adding a feature)      | [development.md](development.md)         |

## What the app does

| Page            | Route            | What it does                                                                                   |
|-----------------|------------------|------------------------------------------------------------------------------------------------|
| Dashboard       | `/`              | Live CPU / memory / disk stats, refreshed every few seconds (interval set in Settings).        |
| System          | `/system`        | Computer, Windows, hardware and disk information.                                              |
| Date & Time     | `/date-time`     | Shows time settings; sync the clock now and turn automatic sync on/off (**admin**).           |
| Network         | `/network`       | Adapters, internet test, ping a host; restart / disable / enable an adapter (**admin**); turn the Wi-Fi switch on/off. |
| Power           | `/power`         | Restart, shut down, sleep, hibernate after a delay, and cancel a pending shutdown.             |
| Maintenance     | `/maintenance`   | Security status, services, SFC / DISM checks with live progress, temp-file clean, network diagnostics. |
| Activity        | `/activity`      | Log of every Windows action you triggered and whether it succeeded.                            |
| Reports         | `/reports`       | Create a full PC report (system, network, internet, time, security, services); view, download, delete. |
| Settings        | `/settings`      | Refresh interval (5–10 s), default ping target, power-action delay (10–300 s).                 |

**admin** = Windows shows a UAC prompt, because the action needs administrator rights.
Risky actions (power, adapters, deleting files/reports) ask you to confirm first.

## How it is built (where to find things)

```
Browser click
  → routes/web.php                     (every URL, with a name such as 'network.ping')
  → app/Http/Controllers/*Controller   (one controller per page)
  → app/Services/PowerShell.php        (run() / runAsAdministrator())
  → resources/powershell/*.ps1         (the only code that touches Windows; prints one JSON document)
  → resources/views/<page>/index.blade.php
```

- **Windows actions** only run through the predefined scripts in `resources/powershell`. Nothing typed in
  the browser is ever run as a command. Admin scripts go through `elevate.ps1`, which shows the UAC prompt.
- **Activity log**: `app/Models/ActivityLog.php` (`ActivityLog::record()`), table `activity_logs`.
- **Settings**: `app/Models/Setting.php`, defaults in `config/guardian.php`.
- **Reports & maintenance logs**: saved in `storage/app/private/reports` and `storage/app/private/maintenance`.
- **Database**: SQLite file `database/database.sqlite` (one per PC, not in git).
- **Front end**: Vite + Tailwind CSS 4, entry files `resources/css/app.css` and `resources/js/app.js`,
  layout `resources/views/layouts/app.blade.php`.
- **Launcher**: `guardian.bat` (starts the server, opens the app window) and the
  `php artisan guardian:install-shortcut` command (`app/Console/Commands/InstallShortcut.php`).
- **Debugging**: with `APP_DEBUG=true`, the Debugbar at the bottom of each page shows the route,
  controller and view used. Errors are written to `storage/logs/laravel.log`.
