<?php

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('provider signup is blocked until admin approval then can login', function () {
    $this->withoutMiddleware(PreventRequestForgery::class);

    $admin = User::factory()->create([
        'role' => 'admin',
        'stakeholder_approved_at' => now(),
    ]);

    $registerResponse = $this->post(route('register.store'), [
        'name' => 'Provider Candidate',
        'email' => 'provider.candidate@example.com',
        'role' => 'provider',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $registerResponse->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticated();

    $candidate = User::query()->where('email', 'provider.candidate@example.com')->first();

    expect($candidate)->not->toBeNull();
    expect($candidate?->role)->toBe('provider');
    expect($candidate?->stakeholder_approved_at)->toBeNull();

    $this->post(route('logout'));
    $this->assertGuest();

    $blockedLogin = $this->post(route('login.store'), [
        'email' => 'provider.candidate@example.com',
        'password' => 'password',
    ]);

    $blockedLogin->assertSessionHasErrors('email');
    $this->assertGuest();

    $this
        ->withoutMiddleware(PreventRequestForgery::class)
        ->actingAs($admin)
        ->patch(route('admin.alerts.stakeholder.approve', $candidate))
        ->assertRedirect(route('admin.alerts'));

    expect($candidate?->fresh()->stakeholder_approved_at)->not->toBeNull();

    $this->post(route('logout'));
    $this->assertGuest();

    $allowedLogin = $this->post(route('login.store'), [
        'email' => 'provider.candidate@example.com',
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $allowedLogin->assertRedirect(route('dashboard', absolute: false));
});
