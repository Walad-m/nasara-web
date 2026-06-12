<?php

use App\Jobs\ReassignBlockedOrder;
use App\Models\AgentInteraction;
use App\Models\OrderRequest;
use App\Models\ProviderAssignment;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

test('provider can accept an unassigned provider assignment', function () {
    $provider = User::factory()->create(['role' => 'provider']);

    $order = OrderRequest::create([
        'order_id' => 'ORD-PROVIDER-ACCEPT-1',
        'status' => 'reassigned_provider',
    ]);

    $assignment = ProviderAssignment::create([
        'order_request_id' => $order->id,
        'provider_user_id' => null,
        'status' => 'pending_acceptance',
        'assigned_at' => now(),
        'due_at' => now()->addMinutes(2),
    ]);

    $this
        ->withoutMiddleware(PreventRequestForgery::class)
        ->actingAs($provider)
        ->patch(route('provider.assignments.accept', $assignment))
        ->assertRedirect(route('provider.queue'));

    $assignment->refresh();

    expect($assignment->provider_user_id)->toBe($provider->id);
    expect($assignment->status)->toBe('assigned');
    expect(AgentInteraction::where('action', 'provider.assignment.accepted')->exists())->toBeTrue();
});

test('provider can decline own assignment and trigger reroute job', function () {
    Queue::fake();

    $provider = User::factory()->create(['role' => 'provider']);

    $order = OrderRequest::create([
        'order_id' => 'ORD-PROVIDER-DECLINE-1',
        'status' => 'reassigned_provider',
    ]);

    $assignment = ProviderAssignment::create([
        'order_request_id' => $order->id,
        'provider_user_id' => $provider->id,
        'status' => 'assigned',
        'assigned_at' => now(),
        'due_at' => now()->addMinutes(2),
    ]);

    $this
        ->withoutMiddleware(PreventRequestForgery::class)
        ->actingAs($provider)
        ->patch(route('provider.assignments.decline', $assignment))
        ->assertRedirect(route('provider.queue'));

    expect($assignment->fresh()->status)->toBe('declined');
    expect($order->fresh()->status)->toBe('reroute_pending');

    Queue::assertPushed(ReassignBlockedOrder::class, function (ReassignBlockedOrder $job) use ($order): bool {
        return $job->orderRequestId === $order->id;
    });

    expect(AgentInteraction::where('action', 'provider.assignment.declined')->exists())->toBeTrue();
});
