<?php

use Illuminate\Support\Facades\Process;

it('renders hardware, drives and disk health', function () {
    Process::fake(['*system-info.ps1*' => powerShellResult('system-info')]);
    $system = powerShellFixture('system-info');

    $this->get(route('system'))
        ->assertOk()
        ->assertSee($system['cpu']['name'])
        ->assertSee($system['drives'][0]['letter'])
        ->assertSee($system['physical_disks'][0]['name'])
        ->assertSee($system['physical_disks'][0]['health']);
});

it('renders an error page when Windows does not answer', function () {
    Process::fake(['*' => Process::result(errorOutput: 'Could not read system information: access denied', exitCode: 1)]);

    $this->get(route('system'))
        ->assertServiceUnavailable()
        ->assertSee('access denied')
        ->assertSee('Try again');
});
