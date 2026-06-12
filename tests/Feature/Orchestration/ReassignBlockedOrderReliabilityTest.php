<?php

use App\Jobs\ReassignBlockedOrder;
use App\Models\AgentInteraction;
use App\Models\OrderRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('reassign job exposes configured retry policy', function () {
    config()->set('sla.reassignment_tries', 4);
    config()->set('sla.reassignment_timeout_seconds', 45);
    config()->set('sla.reassignment_backoff_seconds', [5, 15, 45]);

    $job = new ReassignBlockedOrder(999);

    expect($job->tries)->toBe(4);
    expect($job->timeout)->toBe(45);
    expect($job->backoff())->toBe([5, 15, 45]);
});

test('reassign job dead-letter path marks order failed and writes audit interaction', function () {
    $order = OrderRequest::create([
        'order_id' => 'ORD-REROUTE-FAIL-1',
        'status' => 'reroute_pending',
    ]);

    $job = new ReassignBlockedOrder($order->id);
    $job->failed(new RuntimeException('Simulated provider routing failure'));

    $order->refresh();

    expect($order->status)->toBe('reroute_failed');
    expect($order->metadata['dead_letter']['job'] ?? null)->toBe(ReassignBlockedOrder::class);
    expect($order->metadata['dead_letter']['message'] ?? null)->toBe('Simulated provider routing failure');

    expect(AgentInteraction::where('action', 'orchestration.provider_reassignment.failed')->exists())->toBeTrue();
});
