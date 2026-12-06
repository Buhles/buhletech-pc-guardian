<?php

namespace App\Services;

use App\Exceptions\PowerShellException;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Process;
use InvalidArgumentException;

/**
 * Runs the predefined scripts in resources/powershell and returns their JSON result.
 *
 * Only script names from this folder can be run, and arguments are passed as separate
 * process arguments, never as a command string, so nothing from the browser is executed.
 */
class PowerShell
{
    /**
     * Run a script as the current user.
     *
     * @param  array<string, string|int>  $arguments  Script parameters, e.g. ['Target' => '8.8.8.8'].
     * @return array<string, mixed>
     */
    public function run(string $script, array $arguments = []): array
    {
        $this->ensureScriptExists($script);

        $commandLineArguments = [];
        foreach ($arguments as $name => $value) {
            $commandLineArguments[] = "-{$name}";
            $commandLineArguments[] = (string) $value;
        }

        return $this->execute($script, $commandLineArguments, config('guardian.powershell.timeout'));
    }

    /**
     * Run a script with administrator rights. Windows shows a UAC prompt when the app itself is not elevated.
     *
     * @param  array<string, string|int>  $arguments
     * @return array<string, mixed>
     */
    public function runAsAdministrator(string $script, array $arguments = []): array
    {
        $this->ensureScriptExists($script);

        $elevateArguments = ['-Script', $script];
        if ($arguments !== []) {
            $elevateArguments[] = '-ArgumentsBase64';
            $elevateArguments[] = base64_encode(json_encode($arguments, JSON_THROW_ON_ERROR));
        }

        return $this->execute('elevate.ps1', $elevateArguments, config('guardian.powershell.administrator_timeout'));
    }

    /**
     * @param  list<string>  $arguments
     * @return array<string, mixed>
     */
    private function execute(string $script, array $arguments, int $timeout): array
    {
        // Elevated tasks wait for the UAC prompt, so the request may need longer than PHP's default limit.
        set_time_limit($timeout + 30);

        try {
            $result = Process::timeout($timeout)->run([
                config('guardian.powershell.binary'),
                '-NoProfile',
                '-NonInteractive',
                '-ExecutionPolicy',
                'Bypass',
                '-File',
                $this->scriptPath($script),
                ...$arguments,
            ]);
        } catch (ProcessTimedOutException) {
            throw new PowerShellException("Windows did not answer within {$timeout} seconds.");
        }

        if ($result->failed()) {
            $message = trim($result->errorOutput());

            throw new PowerShellException($message !== '' ? $message : "The Windows operation failed (exit code {$result->exitCode()}).");
        }

        $data = json_decode(trim($result->output()), true);

        if (! is_array($data)) {
            throw new PowerShellException('Windows returned a result that could not be read.');
        }

        return $data;
    }

    private function ensureScriptExists(string $script): void
    {
        if (preg_match('/^[a-z0-9-]+\.ps1$/', $script) !== 1 || ! is_file($this->scriptPath($script))) {
            throw new InvalidArgumentException("Unknown PowerShell script [{$script}].");
        }
    }

    private function scriptPath(string $script): string
    {
        return config('guardian.powershell.scripts_path').DIRECTORY_SEPARATOR.$script;
    }
}
