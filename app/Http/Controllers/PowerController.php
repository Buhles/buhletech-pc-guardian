<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Setting;
use App\Services\PowerShell;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PowerController extends Controller
{
    public function index(PowerShell $powerShell): View
    {
        return view('power.index', [
            'power' => $powerShell->run('power-info.ps1'),
            'delaySeconds' => (int) Setting::read('power_delay'),
        ]);
    }

    public function perform(Request $request, PowerShell $powerShell): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:restart,shutdown,sleep,hibernate'],
            'confirmed' => ['accepted'],
        ]);

        $action = $validated['action'];
        $delaySeconds = (int) Setting::read('power_delay');

        ActivityLog::record(
            'power',
            ['restart' => 'Restart requested', 'shutdown' => 'Shutdown requested', 'sleep' => 'Sleep requested', 'hibernate' => 'Hibernate requested'][$action],
            fn (): array => $powerShell->run('power-action.ps1', ['Action' => $action, 'DelaySeconds' => $delaySeconds]),
            fn (): string => in_array($action, ['restart', 'shutdown'], true)
                ? "Scheduled in {$delaySeconds} seconds."
                : 'Started.',
        );

        $message = match ($action) {
            'restart' => "Windows will restart in {$delaySeconds} seconds. Save your work now, or cancel below.",
            'shutdown' => "Windows will shut down in {$delaySeconds} seconds. Save your work now, or cancel below.",
            'sleep' => 'The computer is going to sleep.',
            'hibernate' => 'The computer is hibernating.',
        };

        return redirect()->route('power')
            ->with('status', $message)
            ->with('shutdownPending', in_array($action, ['restart', 'shutdown'], true));
    }

    public function cancel(PowerShell $powerShell): RedirectResponse
    {
        ActivityLog::record(
            'power',
            'Scheduled restart or shutdown cancelled',
            fn (): array => $powerShell->run('power-action.ps1', ['Action' => 'cancel']),
        );

        return redirect()->route('power')->with('status', 'The scheduled restart or shutdown was cancelled.');
    }
}
