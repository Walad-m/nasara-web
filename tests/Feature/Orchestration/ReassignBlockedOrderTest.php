<?php

use App\Jobs\ReassignBlockedOrder;
use App\Models\AgentInteraction;
use App\Models\OrderRequest;
use App\Models\ProviderAssignment;
use App\Models\User;
use App\Services\Orchestration\ProviderRouter;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('reassign blocked order picks least-loaded provider and logs interaction', function () {
    $providerA = User::factory()->create(['role' => 'provider']);
    $providerB = User::factory()->create(['role' => 'provider']);

    $existingOrder = OrderRequest::create([
        'order_id' => 'ORD-EXISTING-1',
        'status' => 'accepted',
    ]);

    ProviderAssignment::create([
        'order_request_id' => $existingOrder->id,
        'provider_user_id' => $providerA->id,
        'status' => 'assigned',
        'assigned_at' => now(),
        'due_at' => now()->addMinute(),
    ]);

    $rerouteOrder = OrderRequest::create([
        'order_id' => 'ORD-REROUTE-1',
        'status' => 'reroute_pending',
    ]);

    $job = new ReassignBlockedOrder($rerouteOrder->id);
    $job->handle(app(ProviderRouter::class));

    $rerouteOrder->refresh();

    expect($rerouteOrder->status)->toBe('reassigned_provider');

    $assignment = ProviderAssignment::where('order_request_id', $rerouteOrder->id)->firstOrFail();
    expect($assignment->provider_user_id)->toBe($providerB->id);
    expect($assignment->status)->toBe('assigned');

    expect(AgentInteraction::where('action', 'orchestration.provider_reassignment.created')->exists())->toBeTrue();
});

test('reassign blocked order stays pending acceptance when no provider is available', function () {
    $rerouteOrder = OrderRequest::create([
        'order_id' => 'ORD-REROUTE-2',
        'status' => 'reroute_pending',
    ]);

    $job = new ReassignBlockedOrder($rerouteOrder->id);
    $job->handle(app(ProviderRouter::class));

    $assignment = ProviderAssignment::where('order_request_id', $rerouteOrder->id)->firstOrFail();

    expect($assignment->provider_user_id)->toBeNull();
    expect($assignment->status)->toBe('pending_acceptance');
    expect($rerouteOrder->fresh()->status)->toBe('reassigned_provider');
});
