<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Services\PowerShell;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Report file names: only names the app generated can be opened, downloaded or deleted.
     */
    public const FILE_PATTERN = 'guardian-report-\d{8}-\d{6}\.txt';

    public function index(): View
    {
        $disk = Storage::disk('local');
        $folder = config('guardian.reports_folder');

        $reports = collect($disk->files($folder))
            ->map(fn (string $path): string => basename($path))
            ->filter(fn (string $file): bool => preg_match('/^'.self::FILE_PATTERN.'$/', $file) === 1)
            ->sortDesc()
            ->map(fn (string $file): array => [
                'file' => $file,
                'size' => $disk->size("{$folder}/{$file}"),
                'created_at' => Carbon::createFromTimestamp($disk->lastModified("{$folder}/{$file}"))->setTimezone(config('app.timezone')),
            ])
            ->values();

        return view('reports.index', ['reports' => $reports]);
    }

    public function store(PowerShell $powerShell): RedirectResponse
    {
        $file = 'guardian-report-'.now()->format('Ymd-His').'.txt';

        ActivityLog::record(
            'reports',
            'Diagnostic report generated',
            function () use ($powerShell, $file): void {
                $report = view('reports.report', [
                    'generatedAt' => now(),
                    'system' => $powerShell->run('system-info.ps1'),
                    'network' => $powerShell->run('network-info.ps1'),
                    'internet' => $powerShell->run('internet-test.ps1'),
                    'dateTime' => $powerShell->run('datetime-info.ps1'),
                    'security' => $powerShell->run('security-status.ps1'),
                    'services' => $powerShell->run('services-status.ps1')['services'],
                    'recentActivity' => ActivityLog::query()->latest('id')->limit(15)->get(),
                ])->render();

                Storage::disk('local')->put(config('guardian.reports_folder')."/{$file}", $report);
            },
            fn (): string => $file,
        );

        return redirect()->route('reports.show', $file)->with('status', 'The diagnostic report is ready.');
    }

    /**
     * A printable view of the report; the browser's "Save as PDF" turns it into a PDF.
     */
    public function show(string $report): View
    {
        return view('reports.show', [
            'file' => $report,
            'content' => Storage::disk('local')->get($this->path($report)),
        ]);
    }

    public function download(string $report): StreamedResponse
    {
        return Storage::disk('local')->download($this->path($report), $report, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function destroy(Request $request, string $report): RedirectResponse
    {
        $request->validate(['confirmed' => ['accepted']]);

        Storage::disk('local')->delete($this->path($report));

        return redirect()->route('reports')->with('status', "{$report} was deleted.");
    }

    private function path(string $report): string
    {
        $path = config('guardian.reports_folder')."/{$report}";

        abort_unless(Storage::disk('local')->exists($path), 404);

        return $path;
    }
}
