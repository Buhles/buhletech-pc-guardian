<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('settings.edit', [
            'settings' => collect(array_keys(config('guardian.defaults')))
                ->mapWithKeys(fn (string $key): array => [$key => Setting::read($key)])
                ->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'refresh_interval' => ['required', 'integer', 'between:5,10'],
            'ping_target' => ['required', 'string', 'max:253', 'regex:'.NetworkController::TARGET_PATTERN],
            'power_delay' => ['required', 'integer', 'between:10,300'],
        ]);

        foreach ($validated as $key => $value) {
            Setting::write($key, $value);
        }

        return redirect()->route('settings')->with('status', 'Settings saved.');
    }
}
