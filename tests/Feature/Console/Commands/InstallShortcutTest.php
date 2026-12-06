<?php

use Illuminate\Support\Facades\Process;

it('creates a desktop shortcut to the launcher', function () {
    Process::fake(['*create-shortcut.ps1*' => Process::result(json_encode(['location' => 'desktop', 'path' => 'C:\Users\Test\Desktop\BuhleTech PC Guardian.lnk']))]);

    $this->artisan('guardian:install-shortcut')
        ->expectsOutputToContain('Shortcut created')
        ->assertSuccessful();

    Process::assertRanTimes(fn ($process) => in_array('desktop', $process->command, true)
        && in_array(base_path('guardian.bat'), $process->command, true), 1);
    Process::assertDidntRun(fn ($process) => in_array('startup', $process->command, true));
});

it('also creates a startup shortcut when asked', function () {
    Process::fake(['*create-shortcut.ps1*' => Process::result(json_encode(['location' => 'startup', 'path' => 'C:\Startup\BuhleTech PC Guardian.lnk']))]);

    $this->artisan('guardian:install-shortcut', ['--startup' => true])->assertSuccessful();

    Process::assertRan(fn ($process) => in_array('startup', $process->command, true));
});

it('fails with the Windows error message', function () {
    Process::fake(['*' => Process::result(errorOutput: 'Could not create the shortcut: access denied', exitCode: 1)]);

    $this->artisan('guardian:install-shortcut')
        ->expectsOutputToContain('access denied')
        ->assertFailed();
});
