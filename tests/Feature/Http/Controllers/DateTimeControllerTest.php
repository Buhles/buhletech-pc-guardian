<?php

use App\Enums\ActivityStatus;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Process;

describe('index', function () {
    it('renders the time zone, sync status and time service', function () {
        Process::fake(['*datetime-info.ps1*' => powerShellResult('datetime-info')]);
        $dateTime = powerShellFixture('datetime-info');

        $this->get(route('date-time'))
            ->assertOk()
            ->assertSee($dateTime['time_zone']['name'])
            ->assertSee('Synchronise now')
            ->assertSee('Turn off');
    });
});

describe('sync', function () {
    it('synchronises the clock as administrator and logs it', function () {
        Process::fake(['*elevate.ps1*' => Process::result('{"output":"The command completed successfully.","time_before":"2026-12-06T10:00:00+02:00","time_after":"2026-12-06T10:05:00+02:00"}')]);

        $this->post(route('date-time.sync'))
            ->assertRedirect(route('date-time'))
            ->assertSessionHas('status', 'The clock was synchronised. It now reads 10:05:00, 6 December 2026.');

        Process::assertRan(fn ($process) => in_array('time-sync.ps1', $process->command, true));
        expect(ActivityLog::sole())
            ->category->toBe('datetime')
            ->status->toBe(ActivityStatus::Success)
            ->result->toContain('10:05:00');
    });

    it('logs a failure and shows the reason when the administrator prompt is declined', function () {
        Process::fake(['*' => Process::result(errorOutput: 'Administrator permission was not given, so nothing was changed.', exitCode: 1)]);

        $this->from(route('date-time'))
            ->post(route('date-time.sync'))
            ->assertRedirect(route('date-time'))
            ->assertSessionHas('error', 'Administrator permission was not given, so nothing was changed.');

        expect(ActivityLog::sole())
            ->status->toBe(ActivityStatus::Failed)
            ->result->toBe('Administrator permission was not given, so nothing was changed.');
    });
});

describe('automaticSync', function () {
    it('turns automatic synchronisation on or off', function (string $state, string $message) {
        Process::fake(['*elevate.ps1*' => Process::result('{"automatic_sync":true,"sync_type":"NTP"}')]);

        $this->post(route('date-time.automatic-sync'), ['state' => $state])
            ->assertSessionHas('status', $message);

        $expectedArguments = base64_encode(json_encode(['State' => $state]));
        Process::assertRan(fn ($process) => in_array('time-auto-sync.ps1', $process->command, true)
            && in_array($expectedArguments, $process->command, true));
    })->with([
        ['on', 'Automatic time synchronisation is on.'],
        ['off', 'Automatic time synchronisation is off.'],
    ]);

    it('rejects an unknown state without calling Windows', function () {
        Process::fake();

        $this->post(route('date-time.automatic-sync'), ['state' => 'sometimes'])
            ->assertSessionHasErrors('state');

        Process::assertNothingRan();
    });
});
