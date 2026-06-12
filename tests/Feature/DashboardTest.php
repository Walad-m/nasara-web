<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('patient dashboard shows patient actions', function () {
    $user = User::factory()->create([
        'role' => 'patient',
        'stakeholder_approved_at' => now(),
    ]);

    $this->withoutVite()->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('dashboard')
            ->where('auth.user.role', 'patient'),
        );
});

test('admin dashboard shows admin actions', function () {
    $user = User::factory()->create([
        'role' => 'admin',
        'stakeholder_approved_at' => now(),
    ]);

    $this->withoutVite()->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('dashboard')
            ->where('auth.user.role', 'admin'),
        );
});