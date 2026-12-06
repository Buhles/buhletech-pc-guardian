<?php

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

it('generates a text report from every module and logs it', function () {
    Storage::fake('local');
    $this->freezeTime();
    Process::fake([
        '*system-info.ps1*' => powerShellResult('system-info'),
        '*network-info.ps1*' => powerShellResult('network-info'),
        '*internet-test.ps1*' => powerShellResult('internet-test'),
        '*datetime-info.ps1*' => powerShellResult('datetime-info'),
        '*security-status.ps1*' => powerShellResult('security-status'),
        '*services-status.ps1*' => powerShellResult('services-status'),
    ]);
    $file = 'guardian-report-'.now()->format('Ymd-His').'.txt';

    $this->post(route('reports.store'))
        ->assertRedirect(route('reports.show', $file));

    $report = Storage::disk('local')->get("reports/{$file}");
    expect($report)
        ->toContain('BUHLETECH PC GUARDIAN - DIAGNOSTIC REPORT')
        ->toContain(powerShellFixture('system-info')['cpu']['name'])
        ->toContain('Firewall (Public)')
        ->toContain('Windows Time')
        ->not->toContain('&amp;');
    expect(ActivityLog::sole())->category->toBe('reports')->result->toBe($file);
});

it('does not save a report when Windows does not answer', function () {
    Storage::fake('local');
    Process::fake(['*' => Process::result(errorOutput: 'Could not read system information: WMI is broken', exitCode: 1)]);

    $this->from(route('reports'))
        ->post(route('reports.store'))
        ->assertSessionHas('error', 'Could not read system information: WMI is broken');

    expect(Storage::disk('local')->files('reports'))->toBeEmpty();
});

it('lists, shows, downloads and deletes saved reports', function () {
    Storage::fake('local');
    $file = 'guardian-report-20261206-101500.txt';
    Storage::disk('local')->put("reports/{$file}", 'Report <b>body</b>');

    $this->get(route('reports'))->assertOk()->assertSee($file);
    $this->get(route('reports.show', $file))->assertOk()->assertSee('Report &lt;b&gt;body&lt;/b&gt;', false);
    $this->get(route('reports.download', $file))->assertOk()->assertDownload($file);

    $this->delete(route('reports.destroy', $file), ['confirmed' => '1'])->assertRedirect(route('reports'));
    Storage::disk('local')->assertMissing("reports/{$file}");
});

it('only opens report files the app generated', function (string $file) {
    Storage::fake('local');
    Storage::disk('local')->put('secret.txt', 'secret');

    $this->get("/reports/{$file}")->assertNotFound();
})->with(['..%2Fsecret.txt', 'secret.txt', 'guardian-report-x.txt']);

it('requires confirmation before deleting a report', function () {
    Storage::fake('local');
    $file = 'guardian-report-20261206-101500.txt';
    Storage::disk('local')->put("reports/{$file}", 'Report');

    $this->delete(route('reports.destroy', $file))->assertSessionHasErrors('confirmed');

    Storage::disk('local')->assertExists("reports/{$file}");
});
