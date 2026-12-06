<?php

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(LazilyRefreshDatabase::class)
    // Safety net: these scripts can restart the computer, so no test may ever start a real process.
    ->beforeEach(fn () => Process::preventStrayProcesses())
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * A successful process result whose output is a captured script output from tests/Fixtures/powershell.
 */
function powerShellResult(string $fixture): ProcessResult
{
    return Process::result(file_get_contents(__DIR__."/Fixtures/powershell/{$fixture}.json"));
}

/**
 * The decoded contents of a captured script output.
 *
 * @return array<string, mixed>
 */
function powerShellFixture(string $fixture): array
{
    return json_decode(file_get_contents(__DIR__."/Fixtures/powershell/{$fixture}.json"), true);
}
