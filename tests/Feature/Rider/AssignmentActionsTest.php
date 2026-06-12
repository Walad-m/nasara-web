<?php

use App\Models\AgentInteraction;
use App\Models\DeliveryAssignment;
use App\Models\OrderRequest;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('rider can accept an unassigned delivery assignment', function () {
    $rider = User::factory()->create(['role' => 'rider']);

    $order = OrderRequest::create([
        'order_id' => 'ORD-RIDER-ACCEPT-1',
        'status' => 'reassigned_provider',
    ]);

    $assignment = DeliveryAssignment::create([
        'order_request_id' => $order->id,
        'rider_user_id' => null,
        'status' => 'pending_acceptance',
        'assigned_at' => now(),
        'due_at' => now()->addMinutes(10),
    ]);

    $this
        ->withoutMiddleware(PreventRequestForgery::class)
        ->actingAs($rider)
        ->patch(route('rider.assignments.accept', $assignment))
        ->assertRedirect(route('rider.queue'));

    $assignment->refresh();

    expect($assignment->rider_user_id)->toBe($rider->id);
    expect($assignment->status)->toBe('assigned');
    expect($order->fresh()->status)->toBe('delivery_assigned');
    expect(AgentInteraction::where('action', 'rider.assignment.accepted')->exists())->toBeTrue();
});

test('rider can decline own assignment and create new open delivery assignment', function () {
    $rider = User::factory()->create(['role' => 'rider']);

    $order = OrderRequest::create([
        'order_id' => 'ORD-RIDER-DECLINE-1',
        'status' => 'delivery_assigned',
    ]);

    $assignment = DeliveryAssignment::create([
        'order_request_id' => $order->id,
        'rider_user_id' => $rider->id,
        'status' => 'assigned',
        'assigned_at' => now(),
        'due_at' => now()->addMinutes(10),
    ]);

    $this
        ->withoutMiddleware(PreventRequestForgery::class)
        ->actingAs($rider)
        ->patch(route('rider.assignments.decline', $assignment))
        ->assertRedirect(route('rider.queue'));

    expect($assignment->fresh()->status)->toBe('declined');
    expect($order->fresh()->status)->toBe('delivery_reroute_pending');

    expect(DeliveryAssignment::query()
        ->where('order_request_id', $order->id)
        ->whereNull('rider_user_id')
        ->where('status', 'pending_acceptance')
        ->exists())->toBeTrue();

    expect(AgentInteraction::where('action', 'rider.assignment.declined')->exists())->toBeTrue();
});
