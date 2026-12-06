<?php

namespace App\Console\Commands;

use App\Exceptions\PowerShellException;
use App\Services\PowerShell;
use Illuminate\Console\Command;

class InstallShortcut extends Command
{
    /**
     * @var string
     */
    protected $signature = 'guardian:install-shortcut
                            {--startup : Also start PC Guardian in the background when you sign in to Windows}';

    /**
     * @var string
     */
    protected $description = 'Create a BuhleTech PC Guardian shortcut on the desktop (and optionally in the Startup folder)';

    public function handle(PowerShell $powerShell): int
    {
        $locations = $this->option('startup') ? ['desktop', 'startup'] : ['desktop'];

        foreach ($locations as $location) {
            try {
                $result = $powerShell->run('create-shortcut.ps1', ['Location' => $location, 'Target' => base_path('guardian.bat')]);
            } catch (PowerShellException $exception) {
                $this->components->error($exception->getMessage());

                return self::FAILURE;
            }

            $this->components->info("Shortcut created: {$result['path']}");
        }

        return self::SUCCESS;
    }
}
