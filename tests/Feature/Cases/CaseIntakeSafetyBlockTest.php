<?php

use App\Agents\Contracts\OrchestratorAgent;
use App\Agents\DTO\CaseContext;
use App\Agents\DTO\OrchestrationResult;
use App\Agents\DTO\SafetyResult;
use App\Agents\DTO\TriageResult;
use App\Models\OrderRequest;
use App\Models\SafetyAlert;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

uses(RefreshDatabase::class);

test('case intake blocks request and records safety alert when blocking alert exists', function () {
    $this->app->bind(OrchestratorAgent::class, fn () => new class implements OrchestratorAgent
    {
        public function handle(CaseContext $context): OrchestrationResult
        {
            return new OrchestrationResult(
                orderId: 'ORD-BLOCK-000001',
                triage: new TriageResult(2, 'Needs care soon.'),
                safety: new SafetyResult(true, [
                    [
                        'severity' => 'critical',
                        'code' => 'DOSE_OVER_LIMIT',
                        'message' => 'Dosage exceeds safe threshold for weight.',
                        'supporting_data' => ['weight_kg' => 28, 'dose_mg' => 700],
                    ],
                ]),
                nextAction: 'block_and_reroute',
            );
        }
    });

    $user = User::factory()->create();

    $response = $this
        ->withoutMiddleware(PreventRequestForgery::class)
        ->actingAs($user)
        ->postJson(route('cases.store'), [
            'symptoms' => ['vomiting'],
            'patient_attributes' => [
                'weight_kg' => 28,
                'age' => 9,
            ],
        ]);

    $response
        ->assertCreated()
        ->assertJsonPath('has_blocking_alerts', true)
        ->assertJsonPath('next_action', 'block_and_reroute');

    expect(OrderRequest::where('order_id', 'ORD-BLOCK-000001')->exists())->toBeTrue();
    expect(OrderRequest::where('order_id', 'ORD-BLOCK-000001')->value('status'))->toBe('blocked');

    expect(SafetyAlert::where('code', 'DOSE_OVER_LIMIT')->exists())->toBeTrue();
    expect(SafetyAlert::where('severity', 'critical')->exists())->toBeTrue();
});
