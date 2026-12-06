<?php

use App\Models\ActivityLog;

it('lists activities newest first', function () {
    ActivityLog::factory()->create(['description' => 'Older activity']);
    ActivityLog::factory()->create(['description' => 'Newer activity']);

    $this->get(route('activity'))
        ->assertOk()
        ->assertSeeInOrder(['Newer activity', 'Older activity']);
});

it('filters by area and status', function () {
    ActivityLog::factory()->failed()->create(['category' => 'network', 'description' => 'Failed network action']);
    ActivityLog::factory()->create(['category' => 'network', 'description' => 'Successful network action']);
    ActivityLog::factory()->failed()->create(['category' => 'power', 'description' => 'Failed power action']);

    $this->get(route('activity', ['category' => 'network', 'status' => 'failed']))
        ->assertOk()
        ->assertSee('Failed network action')
        ->assertDontSee('Successful network action')
        ->assertDontSee('Failed power action');
});

it('rejects unknown filters', function () {
    $this->get(route('activity', ['category' => 'secrets']))
        ->assertSessionHasErrors('category');
});
