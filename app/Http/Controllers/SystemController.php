<?php

namespace App\Http\Controllers;

use App\Services\PowerShell;
use Illuminate\View\View;

class SystemController extends Controller
{
    public function index(PowerShell $powerShell): View
    {
        return view('system.index', [
            'system' => $powerShell->run('system-info.ps1'),
        ]);
    }
}
