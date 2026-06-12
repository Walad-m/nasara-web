<?php

use App\Models\OrderRequest;
use App\Models\ProviderAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('provider can view provider queue page', function () {
    $provider = User::factory()->create(['role' => 'provider']);

    OrderRequest::create([
        'order_id' => 'ORD-PROVIDER-INTAKE-1',
        'created_by' => $provider->id,
        'triage_level' => 2,
        'status' => 'accepted',
        'summary' => 'Patient reports ongoing fever and cough.',
    ]);

    $order = OrderRequest::query()->firstOrFail();

    $assignment = ProviderAssignment::create([
        'order_request_id' => $order->id,
        'provider_user_id' => null,
        'status' => 'pending_acceptance',
        'assigned_at' => now(),
        'due_at' => now()->addMinutes(10),
    ]);

    $this->withoutVite()->actingAs($provider)
        ->get(route('provider.queue'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('provider/queue')
            ->has('recentIntakes', 1)
            ->where('recentIntakes.0.orderId', 'ORD-PROVIDER-INTAKE-1')
            ->where('recentIntakes.0.claimAssignmentId', $assignment->id),
        );
});

test('patient cannot view provider queue page', function () {
    $patient = User::factory()->create(['role' => 'patient']);

    $this->actingAs($patient)
        ->get(route('provider.queue'))
        ->assertForbidden();
});
