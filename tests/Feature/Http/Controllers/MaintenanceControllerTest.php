<?php

use App\Enums\ActivityStatus;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

describe('index', function () {
    it('renders the tools, the lazy status panels and the maintenance history', function () {
        Process::fake();
        ActivityLog::factory()->create(['category' => 'maintenance', 'description' => 'Temporary files cleaned (user folder)']);
        ActivityLog::factory()->create(['category' => 'network', 'description' => 'Ping test to 8.8.8.8']);

        $this->get(route('maintenance'))
            ->assertOk()
            ->assertSee('System File Checker (SFC)')
            ->assertSee(route('maintenance.security'))
            ->assertSee(route('maintenance.services'))
            ->assertSee('Temporary files cleaned (user folder)')
            ->assertDontSee('Ping test to 8.8.8.8');

        Process::assertNothingRan();
    });

    it('polls the progress of running tasks', function () {
        Process::fake();
        $running = ActivityLog::factory()->running()->create();

        $this->get(route('maintenance'))
            ->assertSee(route('maintenance.tasks.progress', $running));
    });
});

describe('status panels', function () {
    it('warns when the firewall is off', function () {
        Process::fake(['*security-status.ps1*' => powerShellResult('security-status')]);

        $this->get(route('maintenance.security'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('Microsoft Defender')
            ->assertSee('Protected')
            ->assertSee('The firewall is off for some networks.');
    });

    it('lists the important services', function () {
        Process::fake(['*services-status.ps1*' => powerShellResult('services-status')]);

        $this->get(route('maintenance.services'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('Windows Time')
            ->assertSee('Keeps the clock correct');
    });
});

describe('start', function () {
    it('starts SFC in the background and records it as running', function () {
        Storage::fake('local');
        Process::fake(['*maintenance-start.ps1*' => Process::result('{"task":"sfc","started":true}')]);

        $this->post(route('maintenance.tasks.start'), ['task' => 'sfc'])
            ->assertRedirect(route('maintenance'))
            ->assertSessionHas('status');

        $activity = ActivityLog::sole();
        expect($activity->status)->toBe(ActivityStatus::Running)
            ->and($activity->output_file)->toStartWith('maintenance/sfc-');
        Process::assertRan(fn ($process) => in_array('sfc', $process->command, true)
            && in_array(Storage::disk('local')->path($activity->output_file), $process->command, true));
    });

    it('does not start the same task twice', function () {
        Process::fake();
        ActivityLog::factory()->running('maintenance/sfc-20261206-100000.log')->create();

        $this->post(route('maintenance.tasks.start'), ['task' => 'sfc'])
            ->assertSessionHas('error', 'System File Checker (SFC) is already running.');

        Process::assertNothingRan();
    });

    it('marks the task failed when the administrator prompt is declined', function () {
        Storage::fake('local');
        Process::fake(['*' => Process::result(errorOutput: 'Administrator permission was not given, so the task did not start.', exitCode: 1)]);

        $this->from(route('maintenance'))
            ->post(route('maintenance.tasks.start'), ['task' => 'dism-scan'])
            ->assertSessionHas('error', 'Administrator permission was not given, so the task did not start.');

        expect(ActivityLog::sole()->status)->toBe(ActivityStatus::Failed);
    });

    it('rejects tasks that are not on the list', function () {
        Process::fake();

        $this->post(route('maintenance.tasks.start'), ['task' => 'chkdsk'])
            ->assertSessionHasErrors('task');

        Process::assertNothingRan();
    });
});

describe('progress', function () {
    it('shows the latest percentage of a running SFC scan written in UTF-16', function () {
        Storage::fake('local');
        $activity = ActivityLog::factory()->running('maintenance/sfc-1.log')->create();
        Storage::disk('local')->put('maintenance/sfc-1.log', mb_convert_encoding(
            "Beginning system scan.  This process will take some time.\r\n\r\nVerification 12% complete.\rVerification 45% complete.\r",
            'UTF-16LE',
            'UTF-8',
        ));

        $this->get(route('maintenance.tasks.progress', $activity))
            ->assertOk()
            ->assertSee('45.0%')
            ->assertSee('Beginning system scan.')
            ->assertDontSee('Verification 12% complete')
            ->assertDontSee('data-live-stop', false);
    });

    it('records the result when the task has finished', function (string $exitCode, ActivityStatus $status) {
        Storage::fake('local');
        $activity = ActivityLog::factory()->running('maintenance/dism-scan-1.log')->create();
        Storage::disk('local')->put('maintenance/dism-scan-1.log', "Deployment Image Servicing and Management tool\r\n[==========================100.0%==========================]\r\nNo component store corruption detected.\r\nThe operation completed successfully.\r\n");
        Storage::disk('local')->put('maintenance/dism-scan-1.log.exit', $exitCode);

        $this->get(route('maintenance.tasks.progress', $activity))
            ->assertOk()
            ->assertSee('data-live-stop', false);

        expect($activity->fresh())
            ->status->toBe($status)
            ->result->toContain('No component store corruption detected.')
            ->finished_at->not->toBeNull();
    })->with([
        'success' => ['0', ActivityStatus::Success],
        'failure' => ['87', ActivityStatus::Failed],
    ]);

    it('gives up on a task that never reported back', function () {
        Storage::fake('local');
        $activity = ActivityLog::factory()->running('maintenance/sfc-old.log')->create(['created_at' => now()->subHours(4)]);

        $this->get(route('maintenance.tasks.progress', $activity))->assertOk();

        expect($activity->fresh()->status)->toBe(ActivityStatus::Failed);
    });

    it('returns 404 for activities that are not maintenance tasks', function () {
        $activity = ActivityLog::factory()->create(['category' => 'network']);

        $this->get(route('maintenance.tasks.progress', $activity))->assertNotFound();
    });
});

describe('cleanTemporaryFiles', function () {
    it('cleans the user temp folder without administrator rights', function () {
        Process::fake(['*temp-clean.ps1*' => Process::result('{"location":"user","deleted_files":12,"skipped_files":2,"freed_bytes":3145728}')]);

        $this->post(route('maintenance.temp-files'), ['location' => 'user', 'confirmed' => '1'])
            ->assertSessionHas('status', 'Cleaned your temporary files: deleted 12 files and freed 3 MB, 2 in use were skipped.');

        Process::assertRan(fn ($process) => ! in_array('-Script', $process->command, true));
    });

    it('cleans the Windows temp folder through the administrator prompt', function () {
        Process::fake(['*elevate.ps1*' => Process::result('{"location":"windows","deleted_files":1,"skipped_files":0,"freed_bytes":1024}')]);

        $this->post(route('maintenance.temp-files'), ['location' => 'windows', 'confirmed' => '1'])
            ->assertSessionHas('status');

        Process::assertRan(fn ($process) => in_array('temp-clean.ps1', $process->command, true));
        expect(ActivityLog::sole()->description)->toBe('Temporary files cleaned (Windows folder)');
    });

    it('requires confirmation', function () {
        Process::fake();

        $this->post(route('maintenance.temp-files'), ['location' => 'user'])
            ->assertSessionHasErrors('confirmed');

        Process::assertNothingRan();
    });
});

describe('networkDiagnostics', function () {
    it('shows each diagnostic step and logs the advice', function () {
        Process::fake(['*network-diagnostics.ps1*' => powerShellResult('network-diagnostics')]);

        $this->post(route('maintenance.network-diagnostics'))
            ->assertRedirect(route('maintenance'))
            ->assertSessionHas('diagnostics.passed', true);

        expect(ActivityLog::sole()->result)->toBe('Everything looks healthy.');
    });
});
