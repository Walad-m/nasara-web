<?php

use App\Agents\DTO\CaseContext;
use App\Agents\Implementations\GeminiSafetyAgent;
use App\Agents\Implementations\GeminiTriageAgent;
use App\Models\AgentInteraction;
use App\Services\Ai\AiCircuitBreaker;
use App\Services\Ai\GeminiClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

function contextForAiTests(): CaseContext
{
    return new CaseContext(
        patientProfileId: 1,
        orderId: null,
        patientAttributes: ['age' => 22, 'weight_kg' => 50, 'allergies' => ['penicillin']],
        symptoms: ['fever', 'headache'],
    );
}

test('gemini triage agent falls back safely when ai returns malformed json', function () {
    config()->set('services.gemini.api_key', 'test-key');

    Http::fake([
        '*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => 'not-json'],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $agent = new GeminiTriageAgent(new GeminiClient(), app(AiCircuitBreaker::class));

    $result = $agent->assess(contextForAiTests());

    expect($result->urgencyLevel)->toBe(1);
    expect($result->summary)->toContain('Possible non-specific condition');
    expect($result->careInstructions)->not()->toBeEmpty();
    expect(AgentInteraction::where('action', 'ai.triage.response_failed')->exists())->toBeTrue();
});

test('gemini safety agent falls back safely when ai request times out', function () {
    config()->set('services.gemini.api_key', 'test-key');

    Http::fake(function () {
        throw new ConnectionException('timeout');
    });

    $agent = new GeminiSafetyAgent(new GeminiClient(), app(AiCircuitBreaker::class));

    $result = $agent->evaluate(contextForAiTests());

    expect($result->hasBlockingAlerts)->toBeFalse();
    expect($result->alerts)->toBe([]);
    expect(AgentInteraction::where('action', 'ai.safety.response_failed')->exists())->toBeTrue();
});

test('gemini triage summary is sanitized to avoid disease naming', function () {
    config()->set('services.gemini.api_key', 'test-key');

    Http::fake([
        '*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => json_encode([
                                'urgency_level' => 2,
                                'summary' => 'Likely malaria presentation based on reported symptoms.',
                                'care_instructions' => ['Hydrate', 'Seek care soon'],
                            ])],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $agent = new GeminiTriageAgent(new GeminiClient(), app(AiCircuitBreaker::class));

    $result = $agent->assess(contextForAiTests());

    expect(strtolower($result->summary))->not()->toContain('malaria');
    expect(strtolower($result->summary))->toContain('possible infection');
    expect(AgentInteraction::where('action', 'ai.triage.response_processed')->exists())->toBeTrue();
});

test('gemini triage circuit breaker prevents repeated upstream calls after threshold', function () {
    Cache::flush();

    config()->set('services.gemini.api_key', 'test-key');
    config()->set('agents.ai.circuit_breaker.failure_threshold', 1);
    config()->set('agents.ai.circuit_breaker.cooldown_seconds', 60);

    Http::fake(function () {
        throw new ConnectionException('timeout');
    });

    $agent = new GeminiTriageAgent(new GeminiClient(), app(AiCircuitBreaker::class));

    $agent->assess(contextForAiTests());
    $agent->assess(contextForAiTests());

    expect(AgentInteraction::where('action', 'ai.triage.response_failed')->count())->toBe(1);
    expect(AgentInteraction::where('action', 'ai.triage.circuit_open')->count())->toBe(1);
});
