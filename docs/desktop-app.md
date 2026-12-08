# The desktop app (icon, window and launcher)

PC Guardian is a Laravel web app, but it is used like a desktop app:

1. You double-click **BuhleTech PC Guardian** on the desktop.
2. The shortcut runs `guardian.bat` in the project folder.
3. `guardian.bat` starts the PHP server on `http://127.0.0.1:8000` (if it isn't already running) and waits
   until it is ready (up to 15 seconds).
4. It opens the app in **Microsoft Edge app mode**: its own window, no tabs, no address bar.
   If Edge isn't installed, it opens in your default browser instead.

The server only listens on `127.0.0.1`, so other computers on the network cannot reach it.

## Creating the icon

```bash
php artisan guardian:install-shortcut            # desktop icon
php artisan guardian:install-shortcut --startup  # desktop icon + start the server when you sign in
```

Running it again simply replaces the existing icon. The shortcut is made by
`resources/powershell/create-shortcut.ps1`.

With `--startup`, a second shortcut goes in your Windows Startup folder and runs
`guardian.bat /background`: it starts the server minimised and does not open a window. Clicking the desktop
icon later opens the window straight away. To undo it, press `Win + R`, type `shell:startup`, and delete
**BuhleTech PC Guardian** from that folder.

## Starting and stopping

- **Start:** double-click the desktop icon.
- **Close the window:** the server keeps running in the background, so the next start is instant.
- **Stop completely:** close the minimised taskbar window called
  **"BuhleTech PC Guardian - close this window to stop"**.

## How `guardian.bat` finds PHP and Edge

- PHP: uses `php` from your PATH. If there isn't one, it tries `C:\xampp\php\php.exe`. If your PHP is
  elsewhere and not on PATH, add it to PATH (or change the `PHP=` line in `guardian.bat`).
- Edge: looks in `Program Files (x86)\Microsoft\Edge` and then `Program Files\Microsoft\Edge`.

`guardian.bat` must keep **Windows (CRLF) line endings**. `.gitattributes` has `*.bat text eol=crlf` for
this, because batch files can break with Unix line endings.

## Troubleshooting

| Problem                                              | Fix                                                                                      |
|------------------------------------------------------|------------------------------------------------------------------------------------------|
| Window opens but says "can't reach this page"        | The server didn't start. Run `guardian.bat` from a terminal to see the error; usually PHP isn't on PATH. |
| Window shows "500 Server Error"                      | See `storage/logs/laravel.log`, and [setup-new-pc.md](setup-new-pc.md) (missing `.env`/key/database). |
| Icon does nothing / points to the wrong folder       | Run `php artisan guardian:install-shortcut` again from the correct project folder.        |
| Port 8000 already used by another program            | Close that program, or change `8000` in `guardian.bat` (three places) and `APP_URL` in `.env`. |
| Wi-Fi shows "Wi-Fi turned off" after Enable         | Enabling the adapter doesn't flip the Windows Wi-Fi switch. Click **Turn Wi-Fi on** on the Network page. |
| Wi-Fi is on but stays "Disconnected"                 | The saved network may be set to "Connect manually". Pick it from the taskbar Wi-Fi menu and tick **Connect automatically**. |
| Admin actions fail                                   | Accept the UAC prompt. If you click "No", the action is cancelled and logged as failed.  |

## Possible next step: a real installer

This setup needs PHP installed on the PC. To get a single `.exe` installer that bundles PHP (so it runs
on a PC without XAMPP), the app could be packaged with NativePHP. That's a bigger job, and the
administrator (UAC) actions would need re-testing.
