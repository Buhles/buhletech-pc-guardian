<?php

return [

    /*
    |--------------------------------------------------------------------------
    | PowerShell
    |--------------------------------------------------------------------------
    |
    | Windows operations run only through the predefined scripts in this
    | folder. The browser can never send a command of its own.
    |
    */

    'powershell' => [
        'binary' => env('GUARDIAN_POWERSHELL', 'powershell.exe'),
        'scripts_path' => resource_path('powershell'),
        'timeout' => 120,
        'administrator_timeout' => 300,
    ],

    /*
    |--------------------------------------------------------------------------
    | Defaults for the settings page
    |--------------------------------------------------------------------------
    */

    'defaults' => [
        'refresh_interval' => 10,
        'ping_target' => '8.8.8.8',
        'power_delay' => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Storage folders (on the "local" disk, storage/app/private)
    |--------------------------------------------------------------------------
    */

    'reports_folder' => 'reports',
    'maintenance_logs_folder' => 'maintenance',

];
