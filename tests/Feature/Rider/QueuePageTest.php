<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('rider can view rider queue page', function () {
    $rider = User::factory()->create(['role' => 'rider']);

    $this->withoutVite()->actingAs($rider)
        ->get(route('rider.queue'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('rider/queue'));
});

test('patient cannot view rider queue page', function () {
    $patient = User::factory()->create(['role' => 'patient']);

    $this->actingAs($patient)
        ->get(route('rider.queue'))
        ->assertForbidden();
});
