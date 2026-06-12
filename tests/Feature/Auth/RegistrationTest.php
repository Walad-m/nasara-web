<?php

use Laravel\Fortify\Features;
use App\Models\User;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('stakeholder can register but starts pending approval', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Provider Applicant',
        'email' => 'provider.applicant@example.com',
        'role' => 'provider',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $user = User::query()->where('email', 'provider.applicant@example.com')->first();

    expect($user)->not->toBeNull();
    expect($user?->role)->toBe('provider');
    expect($user?->stakeholder_approved_at)->toBeNull();

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});