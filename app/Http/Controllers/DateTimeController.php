<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Services\PowerShell;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DateTimeController extends Controller
{
    public function index(PowerShell $powerShell): View
    {
        return view('date-time.index', [
            'dateTime' => $powerShell->run('datetime-info.ps1'),
        ]);
    }

    public function sync(PowerShell $powerShell): RedirectResponse
    {
        $result = ActivityLog::record(
            'datetime',
            'System time synchronised',
            fn (): array => $powerShell->runAsAdministrator('time-sync.ps1'),
            fn (array $result): string => sprintf(
                'Clock read %s before and %s after synchronising.',
                Carbon::parse($result['time_before'])->format('j M Y H:i:s'),
                Carbon::parse($result['time_after'])->format('j M Y H:i:s'),
            ),
        );

        return redirect()->route('date-time')
            ->with('status', 'The clock was synchronised. It now reads '.Carbon::parse($result['time_after'])->format('H:i:s, j F Y').'.');
    }

    public function automaticSync(Request $request, PowerShell $powerShell): RedirectResponse
    {
        $validated = $request->validate([
            'state' => ['required', 'in:on,off'],
        ]);

        $turningOn = $validated['state'] === 'on';

        ActivityLog::record(
            'datetime',
            $turningOn ? 'Automatic time synchronisation turned on' : 'Automatic time synchronisation turned off',
            fn (): array => $powerShell->runAsAdministrator('time-auto-sync.ps1', ['State' => $validated['state']]),
        );

        return redirect()->route('date-time')
            ->with('status', $turningOn ? 'Automatic time synchronisation is on.' : 'Automatic time synchronisation is off.');
    }
}
