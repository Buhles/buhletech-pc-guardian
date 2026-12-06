<?php

use App\Exceptions\PowerShellException;
use App\Services\PowerShell;
use Illuminate\Support\Facades\Process;

it('runs a predefined script with its arguments and returns the decoded JSON', function () {
    Process::fake(['*' => powerShellResult('ping')]);

    $result = app(PowerShell::class)->run('ping.ps1', ['Target' => '8.8.8.8', 'Count' => 2]);

    expect($result['target'])->toBe('8.8.8.8');
    Process::assertRan(fn ($process) => is_array($process->command)
        && in_array('-File', $process->command, true)
        && str_ends_with($process->command[array_search('-File', $process->command, true) + 1], 'ping.ps1')
        && array_slice($process->command, -4) === ['-Target', '8.8.8.8', '-Count', '2']);
});

it('rejects script names that are not files in the scripts folder', function (string $script) {
    Process::fake();

    app(PowerShell::class)->run($script);
})->with(['..\\evil.ps1', 'missing.ps1', 'ping.ps1; shutdown /s', 'ping'])->throws(InvalidArgumentException::class);

it('throws the script error message when a script fails', function () {
    Process::fake(['*' => Process::result(errorOutput: 'Network adapter \'X\' was not found.', exitCode: 1)]);

    app(PowerShell::class)->run('network-info.ps1');
})->throws(PowerShellException::class, "Network adapter 'X' was not found.");

it('throws when a script returns output that is not JSON', function () {
    Process::fake(['*' => Process::result('WARNING: something')]);

    app(PowerShell::class)->run('network-info.ps1');
})->throws(PowerShellException::class, 'could not be read');

it('runs administrator scripts through elevate.ps1 with base64 JSON arguments', function () {
    Process::fake(['*' => Process::result('{"name":"Wi-Fi","action":"restart","status":"Up"}')]);

    app(PowerShell::class)->runAsAdministrator('network-adapter.ps1', ['Name' => 'Wi-Fi', 'Action' => 'restart']);

    $expectedArguments = base64_encode(json_encode(['Name' => 'Wi-Fi', 'Action' => 'restart']));
    Process::assertRan(fn ($process) => str_ends_with($process->command[6], 'elevate.ps1')
        && array_slice($process->command, -4) === ['-Script', 'network-adapter.ps1', '-ArgumentsBase64', $expectedArguments]);
});
