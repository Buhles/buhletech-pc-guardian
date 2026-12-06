@echo off
rem Starts BuhleTech PC Guardian on http://127.0.0.1:8000 (this computer only) and opens it in the browser.
rem Use "guardian.bat /background" to start the server without opening the browser (used at sign-in).
cd /d "%~dp0"

set "PHP=php"
where php >nul 2>nul || set "PHP=C:\xampp\php\php.exe"

netstat -an | findstr /r /c:"127\.0\.0\.1:8000 .*LISTENING" >nul
if errorlevel 1 (
    start "BuhleTech PC Guardian - close this window to stop" /min "%PHP%" artisan serve --host=127.0.0.1 --port=8000 --no-reload
    timeout /t 3 /nobreak >nul
)

if /i not "%~1"=="/background" start "" http://127.0.0.1:8000
