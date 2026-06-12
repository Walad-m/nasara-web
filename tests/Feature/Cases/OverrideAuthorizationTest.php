<?php

use App\Agents\Contracts\OrchestratorAgent;
use App\Agents\DTO\CaseContext;
use App\Agents\DTO\OrchestrationResult;
use App\Agents\DTO\SafetyResult;
use App\Agents\DTO\TriageResult;
use App\Models\OrderRequest;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('patient cannot override blocking safety warnings', function () {
    $this->app->bind(OrchestratorAgent::class, fn () => new class implements OrchestratorAgent
    {
        public function handle(CaseContext $context): OrchestrationResult
        {
            return new OrchestrationResult(
                orderId: 'ORD-NO-OVERRIDE-1',
                triage: new TriageResult(2, 'Needs care soon.'),
                safety: new SafetyResult(true, [
                    [
                        'severity' => 'critical',
                        'code' => 'INTERACTION',
                        'message' => 'High-risk interaction detected.',
                    ],
                ]),
                nextAction: 'block_and_reroute',
            );
        }
    });

    $user = User::factory()->create(['role' => 'patient']);

    $response = $this
        ->withoutMiddleware(PreventRequestForgery::class)
        ->actingAs($user)
        ->postJson(route('cases.store'), [
            'symptoms' => ['fever'],
            'metadata' => [
                'override_safety' => true,
                'override_reason' => 'Attempting unauthorized override.',
            ],
        ]);

    $response
        ->assertStatus(422)
        ->assertJsonValidationErrors(['metadata.override_safety']);

    expect(OrderRequest::where('order_id', 'ORD-NO-OVERRIDE-1')->exists())->toBeFalse();
});
