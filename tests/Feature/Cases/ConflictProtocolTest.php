<?php

use App\Agents\Contracts\OrchestratorAgent;
use App\Agents\DTO\CaseContext;
use App\Agents\DTO\OrchestrationResult;
use App\Agents\DTO\SafetyResult;
use App\Agents\DTO\TriageResult;
use App\Models\AgentInteraction;
use App\Jobs\ReassignBlockedOrder;
use App\Models\OrderRequest;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

/** @var \Tests\TestCase $this */

test('override attempt on blocking safety alert triggers conflict protocol', function () {
    Queue::fake();

    app()->bind(OrchestratorAgent::class, fn () => new class implements OrchestratorAgent
    {
        public function handle(CaseContext $context): OrchestrationResult
        {
            return new OrchestrationResult(
                orderId: 'ORD-BLOCK-OVERRIDE-1',
                triage: new TriageResult(2, 'Needs care soon.'),
                safety: new SafetyResult(true, [
                    [
                        'severity' => 'critical',
                        'code' => 'ALLERGY_CONTRAINDICATION',
                        'message' => 'Medication conflicts with documented allergy.',
                    ],
                ]),
                nextAction: 'block_and_reroute',
            );
        }
    });

    $user = User::factory()->create(['role' => 'provider']);

    $response = $this
        ->withoutMiddleware(PreventRequestForgery::class)
        ->actingAs($user)
        ->postJson(route('cases.store'), [
            'symptoms' => ['rash'],
            'patient_attributes' => [
                'age' => 31,
                'weight_kg' => 58,
            ],
            'metadata' => [
                'override_safety' => true,
                'override_reason' => 'Provider attempted to continue despite critical alert.',
            ],
        ]);

    $response
        ->assertCreated()
        ->assertJsonPath('has_blocking_alerts', true)
        ->assertJsonPath('next_action', 'block_and_reroute');

    $order = OrderRequest::where('order_id', 'ORD-BLOCK-OVERRIDE-1')->firstOrFail();

    expect($order->status)->toBe('reroute_pending');
    expect($order->metadata['conflict_protocol']['appointment_cancelled'] ?? false)->toBeTrue();
    expect($order->metadata['conflict_protocol']['fulfillment_blocked'] ?? false)->toBeTrue();
    expect($order->metadata['conflict_protocol']['reroute_requested'] ?? false)->toBeTrue();

    expect(AgentInteraction::where('action', 'safety.warning_ignored.conflict_protocol_triggered')->exists())->toBeTrue();

    Queue::assertPushed(ReassignBlockedOrder::class, function (ReassignBlockedOrder $job) use ($order): bool {
        return $job->orderRequestId === $order->id;
    });
});
