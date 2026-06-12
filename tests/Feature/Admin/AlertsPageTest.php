<?php

use App\Models\DeliveryAssignment;
use App\Models\OrderRequest;
use App\Models\ProviderAssignment;
use App\Models\User;
use App\Jobs\ReassignBlockedOrder;
use App\Models\AgentInteraction;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

test('admin can view alerts page with stalled assignment totals', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $providerOrder = OrderRequest::create([
        'order_id' => 'ORD-ADMIN-ALERT-P1',
        'status' => 'reassigned_provider',
    ]);

    ProviderAssignment::create([
        'order_request_id' => $providerOrder->id,
        'provider_user_id' => null,
        'status' => 'pending_acceptance',
        'assigned_at' => now()->subMinutes(5),
        'due_at' => now()->subMinute(),
    ]);

    $riderOrder = OrderRequest::create([
        'order_id' => 'ORD-ADMIN-ALERT-R1',
        'status' => 'delivery_assigned',
    ]);

    DeliveryAssignment::create([
        'order_request_id' => $riderOrder->id,
        'rider_user_id' => null,
        'status' => 'pending_acceptance',
        'assigned_at' => now()->subMinutes(12),
        'due_at' => now()->subMinute(),
    ]);

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.alerts'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/alerts')
            ->where('totals.provider', 1)
            ->where('totals.rider', 1)
            ->where('totals.pendingStakeholders', 0),
        );
});

test('non-admin cannot view alerts page', function () {
    $provider = User::factory()->create(['role' => 'provider']);

    $this->actingAs($provider)
        ->get(route('admin.alerts'))
        ->assertForbidden();
});

test('admin can trigger immediate provider reassignment from alerts', function () {
    Queue::fake();

    $admin = User::factory()->create(['role' => 'admin']);

    $order = OrderRequest::create([
        'order_id' => 'ORD-ADMIN-REASSIGN-P1',
        'status' => 'reassigned_provider',
    ]);

    $assignment = ProviderAssignment::create([
        'order_request_id' => $order->id,
        'provider_user_id' => null,
        'status' => 'pending_acceptance',
        'assigned_at' => now()->subMinutes(6),
        'due_at' => now()->subMinute(),
    ]);

    $this
        ->withoutMiddleware(PreventRequestForgery::class)
        ->actingAs($admin)
        ->patch(route('admin.alerts.provider.reassign', $assignment))
        ->assertRedirect(route('admin.alerts'));

    expect($assignment->fresh()->status)->toBe('timed_out');
    expect($order->fresh()->status)->toBe('reroute_pending');

    Queue::assertPushed(ReassignBlockedOrder::class, function (ReassignBlockedOrder $job) use ($order): bool {
        return $job->orderRequestId === $order->id;
    });

    expect(AgentInteraction::where('action', 'admin.provider_assignment.reassign_now')->exists())->toBeTrue();
});

test('admin can trigger immediate rider reassignment from alerts', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $order = OrderRequest::create([
        'order_id' => 'ORD-ADMIN-REASSIGN-R1',
        'status' => 'delivery_assigned',
    ]);

    $assignment = DeliveryAssignment::create([
        'order_request_id' => $order->id,
        'rider_user_id' => null,
        'status' => 'pending_acceptance',
        'assigned_at' => now()->subMinutes(12),
        'due_at' => now()->subMinute(),
    ]);

    $this
        ->withoutMiddleware(PreventRequestForgery::class)
        ->actingAs($admin)
        ->patch(route('admin.alerts.rider.reassign', $assignment))
        ->assertRedirect(route('admin.alerts'));

    expect($assignment->fresh()->status)->toBe('timed_out');
    expect($order->fresh()->status)->toBe('delivery_reroute_pending');

    expect(DeliveryAssignment::query()
        ->where('order_request_id', $order->id)
        ->whereNull('rider_user_id')
        ->where('status', 'pending_acceptance')
        ->count())->toBe(1);

    expect(AgentInteraction::where('action', 'admin.rider_assignment.reassign_now')->exists())->toBeTrue();
});

test('admin can view pending stakeholders on alerts page', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    User::factory()->create([
        'role' => 'provider',
        'stakeholder_approved_at' => null,
        'email' => 'pending.provider@example.com',
    ]);

    $this->withoutVite()->actingAs($admin)
        ->get(route('admin.alerts'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/alerts')
            ->where('totals.pendingStakeholders', 1)
            ->has('pendingStakeholders', 1),
        );
});

test('admin can approve pending stakeholder from alerts', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $stakeholder = User::factory()->create([
        'role' => 'provider',
        'stakeholder_approved_at' => null,
    ]);

    $this
        ->withoutMiddleware(PreventRequestForgery::class)
        ->actingAs($admin)
        ->patch(route('admin.alerts.stakeholder.approve', $stakeholder))
        ->assertRedirect(route('admin.alerts'));

    expect($stakeholder->fresh()->stakeholder_approved_at)->not->toBeNull();

    expect(AgentInteraction::where('action', 'admin.stakeholder.approve')->exists())->toBeTrue();
});

test('non-admin cannot approve pending stakeholder', function () {
    $provider = User::factory()->create(['role' => 'provider']);

    $stakeholder = User::factory()->create([
        'role' => 'rider',
        'stakeholder_approved_at' => null,
    ]);

    $this
        ->withoutMiddleware(PreventRequestForgery::class)
        ->actingAs($provider)
        ->patch(route('admin.alerts.stakeholder.approve', $stakeholder))
        ->assertForbidden();

    expect($stakeholder->fresh()->stakeholder_approved_at)->toBeNull();
});
