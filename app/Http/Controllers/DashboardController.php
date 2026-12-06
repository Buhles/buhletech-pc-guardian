<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\PowerShell;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('dashboard.index', [
            'refreshInterval' => (int) Setting::read('refresh_interval'),
        ]);
    }

    /**
     * The live part of the dashboard, reloaded by the page every few seconds.
     */
    public function stats(PowerShell $powerShell): View
    {
        return view('dashboard.partials.stats', $powerShell->run('dashboard.ps1'));
    }
}
