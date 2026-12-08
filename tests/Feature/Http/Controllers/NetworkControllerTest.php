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
            ->assertSee('value="1.1.1.1"', false)
            ->assertSee('Turn Wi-Fi off');
    });

    it('offers to turn Wi-Fi on when the adapter is enabled but its Wi-Fi switch is off', function () {
        $info = powerShellFixture('network-info');
        $info['adapters'][1] = [...$info['adapters'][1], 'status' => 'Wi-Fi turned off', 'wifi_radio' => 'off'];
        Process::fake(['*network-info.ps1*' => Process::result(json_encode($info))]);

        $this->get(route('network'))
            ->assertOk()
            ->assertSee('Wi-Fi turned off')
            ->assertSee('Turn Wi-Fi on')
            ->assertDontSee('Turn Wi-Fi off');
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

describe('wifi', function () {
    it('turns the Wi-Fi switch on as the current user after confirmation', function () {
        Process::fake(['*wifi-radio.ps1*' => Process::result('{"name":"Wi-Fi","state":"on","status":"Up"}')]);

        $this->post(route('network.wifi'), ['name' => 'Wi-Fi', 'state' => 'on', 'confirmed' => '1'])
            ->assertRedirect(route('network'))
            ->assertSessionHas('status', 'Wi-Fi on Wi-Fi was turned on. Its status is now Up.');

        Process::assertRan(fn ($process) => array_slice($process->command, -4) === ['-Name', 'Wi-Fi', '-State', 'on']);
        Process::assertDidntRun(fn ($process) => in_array('elevate.ps1', $process->command, true));
        expect(ActivityLog::sole())
            ->description->toBe('Wi-Fi switch of Wi-Fi turned on')
            ->status->toBe(ActivityStatus::Success);
    });

    it('explains when Wi-Fi is on but has not joined a network yet', function () {
        Process::fake(['*wifi-radio.ps1*' => Process::result('{"name":"Wi-Fi","state":"on","status":"Disconnected"}')]);

        $this->post(route('network.wifi'), ['name' => 'Wi-Fi', 'state' => 'on', 'confirmed' => '1'])
            ->assertSessionHas('status', fn (string $status) => str_contains($status, 'has not joined a network yet'));
    });

    it('logs a failure when Windows refuses the change', function () {
        Process::fake(['*' => Process::result(errorOutput: "Could not turn Wi-Fi on for 'Wi-Fi': Windows refused to turn Wi-Fi on (DeniedBySystem).", exitCode: 1)]);

        $this->post(route('network.wifi'), ['name' => 'Wi-Fi', 'state' => 'on', 'confirmed' => '1']);

        expect(ActivityLog::sole())
            ->status->toBe(ActivityStatus::Failed)
            ->result->toContain('DeniedBySystem');
    });

    it('refuses to change Wi-Fi without confirmation or with bad input', function (array $input, string $field) {
        Process::fake();

        $this->post(route('network.wifi'), $input)
            ->assertSessionHasErrors($field);

        Process::assertNothingRan();
    })->with([
        'not confirmed' => [['name' => 'Wi-Fi', 'state' => 'off', 'confirmed' => '0'], 'confirmed'],
        'wildcard name' => [['name' => 'Wi-*', 'state' => 'on', 'confirmed' => '1'], 'name'],
        'unknown state' => [['name' => 'Wi-Fi', 'state' => 'airplane', 'confirmed' => '1'], 'state'],
    ]);
});
