<?php

use App\Models\Setting;

it('shows the defaults when nothing has been saved', function () {
    $this->get(route('settings'))
        ->assertOk()
        ->assertSee('value="10"', false)
        ->assertSee('value="8.8.8.8"', false);
});

it('saves valid settings', function () {
    $this->put(route('settings.update'), ['refresh_interval' => 5, 'ping_target' => 'google.com', 'power_delay' => 60])
        ->assertRedirect(route('settings'))
        ->assertSessionHas('status', 'Settings saved.');

    expect(Setting::read('refresh_interval'))->toBe('5')
        ->and(Setting::read('ping_target'))->toBe('google.com')
        ->and(Setting::read('power_delay'))->toBe('60');
});

it('rejects values outside the allowed ranges', function (array $input, string $field) {
    $this->put(route('settings.update'), [...['refresh_interval' => 5, 'ping_target' => '8.8.8.8', 'power_delay' => 60], ...$input])
        ->assertSessionHasErrors($field);
})->with([
    'refresh too fast' => [['refresh_interval' => 1], 'refresh_interval'],
    'refresh too slow' => [['refresh_interval' => 60], 'refresh_interval'],
    'unsafe ping target' => [['ping_target' => '8.8.8.8 & del *'], 'ping_target'],
    'no time to cancel' => [['power_delay' => 0], 'power_delay'],
]);
