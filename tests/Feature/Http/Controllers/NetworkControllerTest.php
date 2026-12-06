<?php

use App\Enums\ActivityStatus;
use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Support\Facades\Process;

describe('index', function () {
    it('renders adapters with their addresses and the default ping target', function () {
        Process::fake(['*network-info.ps1*' => powerShellResult('network-info')]);
        Setting::write('ping_target', '1.1.1.1');

        $this->get(route('network'))
            ->assertOk()
            ->assertSee('Wi-Fi')
            ->assertSee('192.168.1.50')
            ->assertSee('value="1.1.1.1"', false);
    });
});

describe('internetTest', function () {
    it('shows the connectivity result and logs it', function () {
        Process::fake(['*internet-test.ps1*' => powerShellResult('internet-test')]);

        $this->post(route('network.internet-test'))
            ->assertRedirect(route('network'))
            ->assertSessionHas('internet.online', true);

        expect(ActivityLog::sole()->result)->toStartWith('Online');
    });
});

describe('ping', function () {
    it('pings the target with the chosen count', function () {
        Process::fake(['*ping.ps1*' => powerShellResult('ping')]);

        $this->post(route('network.ping'), ['target' => '8.8.8.8', 'count' => 2])
            ->assertRedirect(route('network'))
            ->assertSessionHas('ping.target', '8.8.8.8');

        Process::assertRan(fn ($process) => array_slice($process->command, -4) === ['-Target', '8.8.8.8', '-Count', '2']);
        expect(ActivityLog::sole()->description)->toBe('Ping test to 8.8.8.8');
    });

    it('rejects targets that are not a host name or IP address', function (string $target) {
        Process::fake();

        $this->post(route('network.ping'), ['target' => $target])
            ->assertSessionHasErrors('target');

        Process::assertNothingRan();
    })->with(['8.8.8.8; shutdown /s', '-Count 1000', '$(Restart-Computer)', 'a b']);
});

describe('adapter', function () {
    it('restarts an adapter as administrator after confirmation', function () {
        Process::fake(['*elevate.ps1*' => Process::result('{"name":"Wi-Fi","action":"restart","status":"Up"}')]);

        $this->post(route('network.adapter'), ['name' => 'Wi-Fi', 'action' => 'restart', 'confirmed' => '1'])
            ->assertRedirect(route('network'))
            ->assertSessionHas('status', 'Wi-Fi was restarted. Its status is now Up.');

        $expectedArguments = base64_encode(json_encode(['Name' => 'Wi-Fi', 'Action' => 'restart']));
        Process::assertRan(fn ($process) => in_array('network-adapter.ps1', $process->command, true)
            && in_array($expectedArguments, $process->command, true));
        expect(ActivityLog::sole())
            ->description->toBe('Network adapter Wi-Fi restarted')
            ->status->toBe(ActivityStatus::Success);
    });

    it('refuses to change an adapter without confirmation', function () {
        Process::fake();

        $this->post(route('network.adapter'), ['name' => 'Wi-Fi', 'action' => 'disable', 'confirmed' => '0'])
            ->assertSessionHasErrors('confirmed');

        Process::assertNothingRan();
    });

    it('rejects wildcard adapter names and unknown actions', function (array $input, string $field) {
        Process::fake();

        $this->post(route('network.adapter'), [...$input, 'confirmed' => '1'])
            ->assertSessionHasErrors($field);

        Process::assertNothingRan();
    })->with([
        'wildcard name' => [['name' => '*', 'action' => 'disable'], 'name'],
        'pattern name' => [['name' => 'Wi-F?', 'action' => 'disable'], 'name'],
        'unknown action' => [['name' => 'Wi-Fi', 'action' => 'remove'], 'action'],
    ]);
});
