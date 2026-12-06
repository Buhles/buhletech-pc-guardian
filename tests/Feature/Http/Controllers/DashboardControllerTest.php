<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Process;

it('renders the dashboard shell with the configured refresh interval without calling Windows', function () {
    Process::fake();
    Setting::write('refresh_interval', 7);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-live-interval="7"', false)
        ->assertSee(route('dashboard.stats'));

    Process::assertNothingRan();
});

it('renders live statistics from the dashboard script', function () {
    Process::fake(['*dashboard.ps1*' => powerShellResult('dashboard')]);
    $stats = powerShellFixture('dashboard');

    $this->get(route('dashboard.stats'))
        ->assertOk()
        ->assertSee($stats['system']['computer_name'])
        ->assertSee($stats['system']['cpu']['load_percent'].'%')
        ->assertSee($stats['system']['windows']['edition'])
        ->assertSee('Online')
        ->assertSee('Wi-Fi');
});

it('shows the Windows error inside the live region when the script fails', function () {
    Process::fake(['*' => Process::result(errorOutput: 'Could not read dashboard information: WMI is broken', exitCode: 1)]);

    $this->get(route('dashboard.stats'), ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertServiceUnavailable()
        ->assertSee('WMI is broken')
        ->assertDontSee('<html', false);
});
