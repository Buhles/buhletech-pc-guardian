<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Setting;
use App\Services\PowerShell;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NetworkController extends Controller
{
    /**
     * A host name, IPv4 or IPv6 address. Also enforced by ping.ps1 itself.
     */
    public const TARGET_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9.\-:]{0,252}$/';

    /**
     * Letters, digits, spaces and the punctuation Windows uses in adapter names. No wildcards.
     */
    public const ADAPTER_NAME_PATTERN = '/^[\pL\pN _.\-()#]{1,100}$/u';

    public function index(PowerShell $powerShell): View
    {
        return view('network.index', [
            'adapters' => $powerShell->run('network-info.ps1')['adapters'],
            'pingTarget' => old('target', Setting::read('ping_target')),
        ]);
    }

    public function internetTest(PowerShell $powerShell): RedirectResponse
    {
        $result = ActivityLog::record(
            'network',
            'Internet connectivity tested',
            fn (): array => $powerShell->run('internet-test.ps1'),
            fn (array $result): string => $result['online']
                ? "Online, {$result['latency_ms']} ms latency, DNS ".($result['dns_working'] ? 'working' : 'not working').'.'
                : 'Offline: public servers did not answer.',
        );

        return redirect()->route('network')->with('internet', $result);
    }

    public function ping(Request $request, PowerShell $powerShell): RedirectResponse
    {
        $validated = $request->validate([
            'target' => ['required', 'string', 'max:253', 'regex:'.self::TARGET_PATTERN],
            'count' => ['nullable', 'integer', 'between:1,10'],
        ], [
            'target.regex' => 'Enter a host name or IP address, for example 8.8.8.8 or google.com.',
        ]);

        $result = ActivityLog::record(
            'network',
            "Ping test to {$validated['target']}",
            fn (): array => $powerShell->run('ping.ps1', ['Target' => $validated['target'], 'Count' => $validated['count'] ?? 4]),
            fn (array $result): string => "{$result['received']} of {$result['sent']} replies"
                .($result['avg_ms'] !== null ? ", average {$result['avg_ms']} ms." : '.'),
        );

        return redirect()->route('network')->with('ping', $result)->withInput(['target' => $validated['target']]);
    }

    public function adapter(Request $request, PowerShell $powerShell): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'regex:'.self::ADAPTER_NAME_PATTERN],
            'action' => ['required', 'in:enable,disable,restart'],
            'confirmed' => ['accepted'],
        ]);

        $pastTense = ['enable' => 'enabled', 'disable' => 'disabled', 'restart' => 'restarted'][$validated['action']];

        $result = ActivityLog::record(
            'network',
            "Network adapter {$validated['name']} {$pastTense}",
            fn (): array => $powerShell->runAsAdministrator('network-adapter.ps1', ['Name' => $validated['name'], 'Action' => $validated['action']]),
            fn (array $result): string => "Adapter status is now {$result['status']}.",
        );

        return redirect()->route('network')->with('status', "{$validated['name']} was {$pastTense}. Its status is now {$result['status']}.");
    }

    /**
     * Turn the Wi-Fi switch (radio) of an enabled Wi-Fi adapter on or off, like Windows Quick Settings.
     */
    public function wifi(Request $request, PowerShell $powerShell): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'regex:'.self::ADAPTER_NAME_PATTERN],
            'state' => ['required', 'in:on,off'],
            'confirmed' => ['accepted'],
        ]);

        $result = ActivityLog::record(
            'network',
            "Wi-Fi switch of {$validated['name']} turned {$validated['state']}",
            fn (): array => $powerShell->run('wifi-radio.ps1', ['Name' => $validated['name'], 'State' => $validated['state']]),
            fn (array $result): string => "Adapter status is now {$result['status']}.",
        );

        $message = "Wi-Fi on {$validated['name']} was turned {$validated['state']}. Its status is now {$result['status']}.";
        if ($validated['state'] === 'on' && $result['status'] !== 'Up') {
            $message .= ' It has not joined a network yet: choose one from the Wi-Fi menu on the Windows taskbar.';
        }

        return redirect()->route('network')->with('status', $message);
    }
}
