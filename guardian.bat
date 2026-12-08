@echo off
rem Starts BuhleTech PC Guardian on http://127.0.0.1:8000 (this computer only) and opens it in its own app window.
rem Use "guardian.bat /background" to start the server without opening a window (used at sign-in).
cd /d "%~dp0"

set "URL=http://127.0.0.1:8000"
set "PHP=php"
where php >nul 2>nul || set "PHP=C:\xampp\php\php.exe"

rem Edge's app mode gives a window without tabs or an address bar; fall back to the default browser.
set "EDGE=%ProgramFiles(x86)%\Microsoft\Edge\Application\msedge.exe"
if not exist "%EDGE%" set "EDGE=%ProgramFiles%\Microsoft\Edge\Application\msedge.exe"

netstat -an | findstr /r /c:"127\.0\.0\.1:8000 .*LISTENING" >nul && goto ready
start "BuhleTech PC Guardian - close this window to stop" /min "%PHP%" artisan serve --host=127.0.0.1 --port=8000 --no-reload

rem Wait up to 15 seconds for the server to start listening.
set /a TRIES=0
:wait
"%SystemRoot%\System32\timeout.exe" /t 1 /nobreak >nul
netstat -an | findstr /r /c:"127\.0\.0\.1:8000 .*LISTENING" >nul && goto ready
set /a TRIES+=1
if %TRIES% lss 15 goto wait

:ready
if /i "%~1"=="/background" exit /b

if exist "%EDGE%" (
    start "" "%EDGE%" --app=%URL% --window-size=1280,860
) else (
    start "" %URL%
)
