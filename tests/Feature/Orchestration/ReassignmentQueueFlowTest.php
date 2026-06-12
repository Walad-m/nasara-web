<?php

use App\Agents\Contracts\OrchestratorAgent;
use App\Agents\DTO\CaseContext;
use App\Agents\DTO\OrchestrationResult;
use App\Agents\DTO\SafetyResult;
use App\Agents\DTO\TriageResult;
use App\Jobs\ReassignBlockedOrder;
use App\Models\OrderRequest;
use App\Models\ProviderAssignment;
use App\Models\User;
use App\Services\Orchestration\ProviderRouter;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

/** @var \Tests\TestCase $this */

test('conflict protocol dispatches reassignment job to configured queue', function () {
    Queue::fake();

    app()->bind(OrchestratorAgent::class, fn () => new class implements OrchestratorAgent
    {
        public function handle(CaseContext $context): OrchestrationResult
        {
            return new OrchestrationResult(
                orderId: 'ORD-QUEUE-DISPATCH-1',
                triage: new TriageResult(2, 'Needs care soon.'),
                safety: new SafetyResult(true, [
                    [
                        'severity' => 'critical',
                        'code' => 'QUEUE_CHECK',
                        'message' => 'Blocking alert for queue dispatch test.',
                    ],
                ]),
                nextAction: 'block_and_reroute',
            );
        }
    });

    $providerUser = User::factory()->create(['role' => 'provider']);

    $this
        ->withoutMiddleware(PreventRequestForgery::class)
        ->actingAs($providerUser)
        ->postJson(route('cases.store'), [
            'symptoms' => ['dizziness'],
            'patient_attributes' => [
                'age' => 30,
                'weight_kg' => 60,
            ],
            'metadata' => [
                'override_safety' => true,
                'override_reason' => 'Queue dispatch verification.',
            ],
        ])
        ->assertCreated();

    $order = OrderRequest::where('order_id', 'ORD-QUEUE-DISPATCH-1')->firstOrFail();

    expect($order->status)->toBe('reroute_pending');
    expect(ProviderAssignment::where('order_request_id', $order->id)->exists())->toBeFalse();

    Queue::assertPushed(ReassignBlockedOrder::class, function (ReassignBlockedOrder $job) use ($order): bool {
        return $job->orderRequestId === $order->id
            && $job->queue === config('sla.reassignment_queue');
    });
});

test('queued reassignment job execution moves order to reassigned provider', function () {
    Queue::fake();

    app()->bind(OrchestratorAgent::class, fn () => new class implements OrchestratorAgent
    {
        public function handle(CaseContext $context): OrchestrationResult
        {
            return new OrchestrationResult(
                orderId: 'ORD-QUEUE-WORKER-1',
                triage: new TriageResult(2, 'Needs care soon.'),
                safety: new SafetyResult(true, [
                    [
                        'severity' => 'critical',
                        'code' => 'WORKER_CHECK',
                        'message' => 'Blocking alert for worker execution test.',
                    ],
                ]),
                nextAction: 'block_and_reroute',
            );
        }
    });

    $providerUser = User::factory()->create(['role' => 'provider']);

    $this
        ->withoutMiddleware(PreventRequestForgery::class)
        ->actingAs($providerUser)
        ->postJson(route('cases.store'), [
            'symptoms' => ['headache'],
            'metadata' => [
                'override_safety' => true,
                'override_reason' => 'Worker simulation verification.',
            ],
        ])
        ->assertCreated();

    $order = OrderRequest::where('order_id', 'ORD-QUEUE-WORKER-1')->firstOrFail();

    $jobToRun = null;

    Queue::assertPushed(ReassignBlockedOrder::class, function (ReassignBlockedOrder $job) use ($order, &$jobToRun): bool {
        if ($job->orderRequestId !== $order->id) {
            return false;
        }

        $jobToRun = $job;

        return true;
    });

    expect($jobToRun)->toBeInstanceOf(ReassignBlockedOrder::class);

    if (! $jobToRun instanceof ReassignBlockedOrder) {
        throw new \RuntimeException('Expected queued reassignment job instance.');
    }

    $jobToRun->handle(app(ProviderRouter::class));

    $order->refresh();

    expect($order->status)->toBe('reassigned_provider');

    $assignment = ProviderAssignment::where('order_request_id', $order->id)->firstOrFail();

    expect($assignment->provider_user_id)->toBe($providerUser->id);
    expect($assignment->status)->toBe('assigned');
});
