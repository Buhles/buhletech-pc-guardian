<?php

it('forbids requests that do not come from this computer', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.20'])
        ->get(route('dashboard'))
        ->assertForbidden();
});

it('allows requests from this computer', function (string $address) {
    $this->withServerVariables(['REMOTE_ADDR' => $address])
        ->get(route('dashboard'))
        ->assertOk();
})->with(['127.0.0.1', '::1']);
