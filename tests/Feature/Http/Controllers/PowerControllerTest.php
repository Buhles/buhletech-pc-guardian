<?php

use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Support\Facades\Process;

describe('index', function () {
    it('renders the power actions and hibernation support', function () {
        Process::fake(['*power-info.ps1*' => powerShellResult('power-info')]);

        $this->get(route('power'))
            ->assertOk()
            ->assertSee('Hibernate')
            ->assertSee('Balanced')
            ->assertSee('A UPS');
    });

    it('marks hibernate as not available when it is turned off', function () {
        $power = [...powerShellFixture('power-info'), 'hibernate_enabled' => false];
        Process::fake(['*power-info.ps1*' => Process::result(json_encode($power))]);

        $this->get(route('power'))
            ->assertOk()
            ->assertSee('Not available')
            ->assertSee('powercfg /hibernate on');
    });
});

describe('perform', function () {
    it('schedules a restart with the configured delay after confirmation', function () {
        Process::fake(['*power-action.ps1*' => Process::result('{"action":"restart","delay_seconds":45}')]);
        Setting::write('power_delay', 45);

        $this->post(route('power.perform'), ['action' => 'restart', 'confirmed' => '1'])
            ->assertRedirect(route('power'))
            ->assertSessionHas('shutdownPending', true)
            ->assertSessionHas('status', 'Windows will restart in 45 seconds. Save your work now, or cancel below.');

        Process::assertRan(fn ($process) => array_slice($process->command, -4) === ['-Action', 'restart', '-DelaySeconds', '45']);
        expect(ActivityLog::sole()->description)->toBe('Restart requested');
    });

    it('does nothing without confirmation', function () {
        Process::fake();

        $this->post(route('power.perform'), ['action' => 'shutdown'])
            ->assertSessionHasErrors('confirmed');

        Process::assertNothingRan();
        expect(ActivityLog::count())->toBe(0);
    });

    it('rejects unknown power actions', function () {
        Process::fake();

        $this->post(route('power.perform'), ['action' => 'format', 'confirmed' => '1'])
            ->assertSessionHasErrors('action');

        Process::assertNothingRan();
    });
});

describe('cancel', function () {
    it('cancels a scheduled shutdown', function () {
        Process::fake(['*power-action.ps1*' => Process::result('{"action":"cancel","delay_seconds":3}')]);

        $this->post(route('power.cancel'))
            ->assertSessionHas('status', 'The scheduled restart or shutdown was cancelled.');

        Process::assertRan(fn ($process) => array_slice($process->command, -2) === ['-Action', 'cancel']);
    });

    it('explains when there is nothing to cancel', function () {
        Process::fake(['*' => Process::result(errorOutput: 'There is no scheduled restart or shutdown to cancel.', exitCode: 1)]);

        $this->from(route('power'))
            ->post(route('power.cancel'))
            ->assertSessionHas('error', 'There is no scheduled restart or shutdown to cancel.');
    });
});
