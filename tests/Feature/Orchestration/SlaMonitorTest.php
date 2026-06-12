<?php

use App\Jobs\MonitorSlaBreaches;
use App\Jobs\ReassignBlockedOrder;
use App\Models\AgentInteraction;
use App\Models\DeliveryAssignment;
use App\Models\OrderRequest;
use App\Models\ProviderAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

test('sla monitor marks overdue provider assignment as timed out and dispatches reroute job', function () {
    Queue::fake();

    $order = OrderRequest::create([
        'order_id' => 'ORD-SLA-PROVIDER-1',
        'status' => 'reassigned_provider',
    ]);

    $assignment = ProviderAssignment::create([
        'order_request_id' => $order->id,
        'provider_user_id' => null,
        'status' => 'pending_acceptance',
        'assigned_at' => now()->subMinutes(5),
        'due_at' => now()->subMinute(),
    ]);

    (new MonitorSlaBreaches())->handle();

    expect($assignment->fresh()->status)->toBe('timed_out');
    expect($order->fresh()->status)->toBe('reroute_pending');

    Queue::assertPushed(ReassignBlockedOrder::class, function (ReassignBlockedOrder $job) use ($order): bool {
        return $job->orderRequestId === $order->id;
    });

    expect(AgentInteraction::where('action', 'sla.provider_assignment.stalled')->exists())->toBeTrue();
});

test('sla monitor marks overdue rider assignment as timed out and creates new open delivery assignment', function () {
    $order = OrderRequest::create([
        'order_id' => 'ORD-SLA-RIDER-1',
        'status' => 'delivery_assigned',
    ]);

    $assignment = DeliveryAssignment::create([
        'order_request_id' => $order->id,
        'rider_user_id' => null,
        'status' => 'pending_acceptance',
        'assigned_at' => now()->subMinutes(15),
        'due_at' => now()->subMinute(),
    ]);

    (new MonitorSlaBreaches())->handle();

    expect($assignment->fresh()->status)->toBe('timed_out');
    expect($order->fresh()->status)->toBe('delivery_reroute_pending');

    expect(DeliveryAssignment::query()
        ->where('order_request_id', $order->id)
        ->whereNull('rider_user_id')
        ->where('status', 'pending_acceptance')
        ->count())->toBe(1);

    expect(AgentInteraction::where('action', 'sla.rider_assignment.stalled')->exists())->toBeTrue();
});
