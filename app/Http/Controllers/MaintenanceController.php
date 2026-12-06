<?php

namespace App\Http\Controllers;

use App\Enums\ActivityStatus;
use App\Exceptions\PowerShellException;
use App\Models\ActivityLog;
use App\Services\PowerShell;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    /**
     * Long-running tasks that run in their own elevated process and report progress through a log file.
     *
     * @var array<string, array{name: string, description: string}>
     */
    public const TASKS = [
        'sfc' => ['name' => 'System File Checker (SFC)', 'description' => 'Finds and repairs damaged Windows system files. Takes 10–30 minutes.'],
        'dism-check' => ['name' => 'DISM quick health check', 'description' => 'Checks whether the Windows image has been flagged as damaged. Takes a few seconds.'],
        'dism-scan' => ['name' => 'DISM full health scan', 'description' => 'Scans the Windows image for damage. Takes 5–20 minutes.'],
    ];

    /**
     * A task with no result after this long is assumed to have died, e.g. because the computer restarted.
     */
    private const STALE_AFTER_HOURS = 3;

    public function index(): View
    {
        return view('maintenance.index', [
            'tasks' => self::TASKS,
            'runningTasks' => ActivityLog::query()
                ->where('category', 'maintenance')
                ->where('status', ActivityStatus::Running)
                ->whereNotNull('output_file')
                ->latest('id')
                ->get(),
            'history' => ActivityLog::query()
                ->where('category', 'maintenance')
                ->where('status', '!=', ActivityStatus::Running)
                ->latest('id')
                ->limit(8)
                ->get(),
        ]);
    }

    public function security(PowerShell $powerShell): View
    {
        return view('maintenance.partials.security', $powerShell->run('security-status.ps1'));
    }

    public function services(PowerShell $powerShell): View
    {
        return view('maintenance.partials.services', $powerShell->run('services-status.ps1'));
    }

    public function start(Request $request, PowerShell $powerShell): RedirectResponse
    {
        $validated = $request->validate([
            'task' => ['required', 'in:'.implode(',', array_keys(self::TASKS))],
        ]);

        $task = $validated['task'];
        $alreadyRunning = ActivityLog::query()
            ->where('category', 'maintenance')
            ->where('status', ActivityStatus::Running)
            ->where('output_file', 'like', config('guardian.maintenance_logs_folder')."/{$task}-%")
            ->exists();

        if ($alreadyRunning) {
            return redirect()->route('maintenance')->with('error', self::TASKS[$task]['name'].' is already running.');
        }

        $outputFile = config('guardian.maintenance_logs_folder')."/{$task}-".now()->format('Ymd-His').'.log';
        Storage::disk('local')->makeDirectory(config('guardian.maintenance_logs_folder'));

        $activity = ActivityLog::create([
            'category' => 'maintenance',
            'description' => self::TASKS[$task]['name'],
            'status' => ActivityStatus::Running,
            'output_file' => $outputFile,
        ]);

        try {
            $powerShell->run('maintenance-start.ps1', [
                'Task' => $task,
                'LogFile' => Storage::disk('local')->path($outputFile),
            ]);
        } catch (PowerShellException $exception) {
            $activity->finish(ActivityStatus::Failed, $exception->getMessage());

            throw $exception;
        }

        return redirect()->route('maintenance')->with('status', self::TASKS[$task]['name'].' has started. You can follow its progress below.');
    }

    /**
     * Progress of a long-running task, polled by the page until it finishes.
     */
    public function progress(ActivityLog $activityLog): View
    {
        abort_unless($activityLog->category === 'maintenance' && $activityLog->output_file !== null, 404);

        $disk = Storage::disk('local');
        $output = $disk->exists($activityLog->output_file) ? $this->decodeToolOutput($disk->get($activityLog->output_file)) : '';
        $exitFile = $activityLog->output_file.'.exit';

        if ($activityLog->status === ActivityStatus::Running) {
            if ($disk->exists($exitFile)) {
                $exitCode = (int) trim($disk->get($exitFile));
                $activityLog->finish(
                    $exitCode === 0 ? ActivityStatus::Success : ActivityStatus::Failed,
                    $this->summarise($output) ?: "The tool ended with exit code {$exitCode}.",
                );
            } elseif ($activityLog->created_at->lt(now()->subHours(self::STALE_AFTER_HOURS))) {
                $activityLog->finish(ActivityStatus::Failed, 'The task stopped without reporting a result. The computer may have restarted.');
            }
        }

        return view('maintenance.partials.progress', [
            'activity' => $activityLog,
            'percent' => $this->latestPercentage($output),
            'lines' => $this->meaningfulLines($output),
        ]);
    }

    public function cleanTemporaryFiles(Request $request, PowerShell $powerShell): RedirectResponse
    {
        $validated = $request->validate([
            'location' => ['required', 'in:user,windows'],
            'confirmed' => ['accepted'],
        ]);

        $location = $validated['location'];
        $label = $location === 'user' ? 'your temporary files' : 'Windows temporary files';

        $result = ActivityLog::record(
            'maintenance',
            'Temporary files cleaned ('.($location === 'user' ? 'user folder' : 'Windows folder').')',
            fn (): array => $location === 'user'
                ? $powerShell->run('temp-clean.ps1', ['Location' => 'user'])
                : $powerShell->runAsAdministrator('temp-clean.ps1', ['Location' => 'windows']),
            fn (array $result): string => $this->describeCleanup($result),
        );

        return redirect()->route('maintenance')->with('status', 'Cleaned '.$label.': '.$this->describeCleanup($result));
    }

    public function networkDiagnostics(PowerShell $powerShell): RedirectResponse
    {
        $result = ActivityLog::record(
            'maintenance',
            'Network diagnostics run',
            fn (): array => $powerShell->run('network-diagnostics.ps1'),
            fn (array $result): string => $result['advice'],
        );

        return redirect()->route('maintenance')->with('diagnostics', $result);
    }

    /**
     * @param  array{deleted_files: int, skipped_files: int, freed_bytes: int}  $result
     */
    private function describeCleanup(array $result): string
    {
        return sprintf(
            'deleted %d %s and freed %s%s.',
            $result['deleted_files'],
            Str::plural('file', $result['deleted_files']),
            Number::fileSize($result['freed_bytes'], maxPrecision: 1),
            $result['skipped_files'] > 0 ? ", {$result['skipped_files']} in use were skipped" : '',
        );
    }

    /**
     * SFC writes UTF-16 when its output is redirected to a file; DISM writes the console code page.
     */
    private function decodeToolOutput(string $raw): string
    {
        if (str_contains($raw, "\0")) {
            return mb_convert_encoding($raw, 'UTF-8', 'UTF-16LE');
        }

        return mb_check_encoding($raw, 'UTF-8') ? $raw : mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
    }

    private function latestPercentage(string $output): ?float
    {
        if (preg_match_all('/(\d{1,3}(?:[.,]\d+)?)\s?%/', $output, $matches) === 0) {
            return null;
        }

        return min(100, (float) str_replace(',', '.', end($matches[1])));
    }

    /**
     * Output lines without blank lines and without the in-place progress updates.
     *
     * @return list<string>
     */
    private function meaningfulLines(string $output): array
    {
        return collect(preg_split('/\r\n|\r|\n/', $output))
            ->map(fn (string $line): string => trim($line))
            ->filter(fn (string $line): bool => $line !== ''
                && preg_match('/^(\[[=\s\d.,%]*\]|Verification \d+% complete\.?)$/', $line) !== 1)
            ->values()
            ->all();
    }

    private function summarise(string $output): string
    {
        return implode(' ', array_slice($this->meaningfulLines($output), -3));
    }
}
