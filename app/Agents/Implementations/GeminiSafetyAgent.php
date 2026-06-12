<?php

namespace App\Agents\Implementations;

use App\Agents\Contracts\SafetyAgent;
use App\Agents\DTO\CaseContext;
use App\Agents\DTO\SafetyResult;
use App\Models\AgentInteraction;
use App\Services\Ai\AiCircuitBreaker;
use App\Services\Ai\GeminiClient;
use Illuminate\Support\Str;
use Throwable;

class GeminiSafetyAgent implements SafetyAgent
{
    public function __construct(
        private readonly GeminiClient $client,
        private readonly AiCircuitBreaker $circuitBreaker,
    )
    {
    }

    public function evaluate(CaseContext $context): SafetyResult
    {
        if (! $this->circuitBreaker->canAttempt('safety')) {
            $this->logSnapshot(
                context: $context,
                action: 'ai.safety.circuit_open',
                payload: ['message' => 'Circuit breaker is open. Falling back to deterministic safety check.'],
            );

            return $this->fallbackResult();
        }

        try {
            $payload = $this->client->generateJson(
                prompt: $this->buildPrompt($context),
                timeoutSeconds: (int) config('agents.timeouts.safety_seconds', 5),
            );

            $alerts = array_values(array_filter((array) ($payload['alerts'] ?? []), fn ($a): bool => is_array($a)));
            $hasBlocking = (bool) ($payload['has_blocking_alerts'] ?? false);

            $this->circuitBreaker->recordSuccess('safety');

            $this->logSnapshot(
                context: $context,
                action: 'ai.safety.response_processed',
                payload: [
                    'has_blocking_alerts' => $hasBlocking,
                    'alerts_count' => count($alerts),
                ],
            );

            return new SafetyResult(
                hasBlockingAlerts: $hasBlocking,
                alerts: $alerts,
            );
        } catch (Throwable $exception) {
            $circuitOpened = $this->circuitBreaker->recordFailure('safety');

            $this->logSnapshot(
                context: $context,
                action: 'ai.safety.response_failed',
                payload: [
                    'message' => $exception->getMessage(),
                    'circuit_opened' => $circuitOpened,
                ],
            );

            return $this->fallbackResult();
        }
    }

    private function buildPrompt(CaseContext $context): string
    {
        return "You are a medication safety assistant. Respond ONLY as strict JSON with keys: has_blocking_alerts (boolean), alerts (array).\n".
            "Each alert object should include severity, code, message, supporting_data.\n".
            "Flag blocking alerts for severe interaction risk, allergy conflict, or unsafe dosage by age/weight.\n".
            'Input context JSON: '.json_encode([
                'symptoms' => $context->symptoms,
                'patient_attributes' => $context->patientAttributes,
                'metadata' => $context->metadata,
            ], JSON_UNESCAPED_SLASHES);
    }

    private function fallbackResult(): SafetyResult
    {
        return new SafetyResult(
            hasBlockingAlerts: false,
            alerts: [],
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function logSnapshot(CaseContext $context, string $action, array $payload): void
    {
        AgentInteraction::create([
            'interaction_id' => (string) Str::uuid(),
            'order_id' => $context->orderId,
            'agent_name' => 'safety-agent',
            'actor_type' => 'system',
            'actor_id' => null,
            'action' => $action,
            'reason' => 'AI safety processing snapshot.',
            'input_payload' => [
                'symptoms_count' => count($context->symptoms),
                'patient_attribute_keys' => array_keys($context->patientAttributes),
            ],
            'output_payload' => $payload,
            'occurred_at' => now(),
        ]);
    }
}
