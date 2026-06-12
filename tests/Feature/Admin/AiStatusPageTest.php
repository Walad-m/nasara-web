<?php

use App\Models\User;
use App\Services\Ai\AiCircuitBreaker;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('admin can view ai status page', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    config()->set('agents.ai.enabled', false);
    config()->set('services.gemini.api_key', '');

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.ai-status'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/ai-status')
            ->where('ai.enabled', false)
            ->where('ai.activeMode', 'fallback')
            ->where('ai.circuitBreaker.triage.is_open', false)
            ->where('ai.circuitBreaker.triage.failure_count', 0)
            ->where('ai.circuitBreaker.safety.is_open', false)
            ->where('ai.circuitBreaker.safety.failure_count', 0),
        );
});

test('ai status page shows open triage breaker when circuit is tripped', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    config()->set('agents.ai.circuit_breaker.failure_threshold', 1);
    config()->set('agents.ai.circuit_breaker.cooldown_seconds', 120);

    app(AiCircuitBreaker::class)->recordFailure('triage');

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.ai-status'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/ai-status')
            ->where('ai.circuitBreaker.triage.is_open', true)
            ->where('ai.circuitBreaker.triage.failure_count', 1),
        );
});

test('non-admin cannot view ai status page', function () {
    $provider = User::factory()->create(['role' => 'provider']);

    $this->actingAs($provider)
        ->get(route('admin.ai-status'))
        ->assertForbidden();
});

test('admin can reset triage breaker from ai status controls', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    config()->set('agents.ai.circuit_breaker.failure_threshold', 1);
    config()->set('agents.ai.circuit_breaker.cooldown_seconds', 120);

    $breaker = app(AiCircuitBreaker::class);
    $breaker->recordFailure('triage');

    $this
        ->withoutMiddleware(PreventRequestForgery::class)
        ->actingAs($admin)
        ->patch(route('admin.ai-status.breaker.reset', ['agent' => 'triage']))
        ->assertRedirect(route('admin.ai-status'));

    expect($breaker->status('triage')['is_open'])->toBeFalse();
    expect($breaker->status('triage')['failure_count'])->toBe(0);
});

test('admin can reset all breakers from ai status controls', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    config()->set('agents.ai.circuit_breaker.failure_threshold', 1);
    config()->set('agents.ai.circuit_breaker.cooldown_seconds', 120);

    $breaker = app(AiCircuitBreaker::class);
    $breaker->recordFailure('triage');
    $breaker->recordFailure('safety');

    $this
        ->withoutMiddleware(PreventRequestForgery::class)
        ->actingAs($admin)
        ->patch(route('admin.ai-status.breaker.reset', ['agent' => 'all']))
        ->assertRedirect(route('admin.ai-status'));

    expect($breaker->status('triage')['is_open'])->toBeFalse();
    expect($breaker->status('triage')['failure_count'])->toBe(0);
    expect($breaker->status('safety')['is_open'])->toBeFalse();
    expect($breaker->status('safety')['failure_count'])->toBe(0);
});

test('non-admin cannot reset breaker', function () {
    $provider = User::factory()->create(['role' => 'provider']);

    $this
        ->withoutMiddleware(PreventRequestForgery::class)
        ->actingAs($provider)
        ->patch(route('admin.ai-status.breaker.reset', ['agent' => 'triage']))
        ->assertForbidden();
});
