<?php

namespace App\Agents\Implementations;

use App\Agents\Contracts\TriageAgent;
use App\Agents\DTO\CaseContext;
use App\Agents\DTO\TriageResult;
use App\Models\AgentInteraction;
use App\Services\Ai\AiCircuitBreaker;
use App\Services\Ai\GeminiClient;
use Illuminate\Support\Str;
use Throwable;

class GeminiTriageAgent implements TriageAgent
{
    public function __construct(
        private readonly GeminiClient $client,
        private readonly AiCircuitBreaker $circuitBreaker,
    )
    {
    }

    public function assess(CaseContext $context): TriageResult
    {
        if (! $this->circuitBreaker->canAttempt('triage')) {
            $this->logSnapshot(
                context: $context,
                action: 'ai.triage.circuit_open',
                payload: ['message' => 'Circuit breaker is open. Falling back to deterministic triage.'],
            );

            return $this->fallbackResult();
        }

        try {
            $payload = $this->client->generateJson(
                prompt: $this->buildPrompt($context),
                timeoutSeconds: (int) config('agents.timeouts.triage_seconds', 5),
            );

            $urgency = max(1, min(3, (int) ($payload['urgency_level'] ?? 1)));
            $summary = $this->sanitizeSummary((string) ($payload['summary'] ?? 'Possible non-specific condition.'));
            $instructions = array_values(array_filter((array) ($payload['care_instructions'] ?? []), fn ($i): bool => is_string($i) && $i !== ''));

            if ($instructions === []) {
                $instructions = ['Hydrate well', 'Rest', 'Escalate if symptoms worsen'];
            }

            $this->circuitBreaker->recordSuccess('triage');

            $this->logSnapshot(
                context: $context,
                action: 'ai.triage.response_processed',
                payload: [
                    'urgency_level' => $urgency,
                    'summary' => $summary,
                    'care_instructions_count' => count($instructions),
                ],
            );

            return new TriageResult(
                urgencyLevel: $urgency,
                summary: $summary,
                careInstructions: $instructions,
            );
        } catch (Throwable $exception) {
            $circuitOpened = $this->circuitBreaker->recordFailure('triage');

            $this->logSnapshot(
                context: $context,
                action: 'ai.triage.response_failed',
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
        return "You are a medical triage assistant. Respond ONLY as strict JSON with keys: urgency_level (1-3 integer), summary (string), care_instructions (array of strings).\n".
            "Rules: never diagnose a disease, never use specific disease names, use general terms like possible infection or possible respiratory issue.\n".
            'Input context JSON: '.json_encode([
                'symptoms' => $context->symptoms,
                'patient_attributes' => $context->patientAttributes,
                'metadata' => $context->metadata,
            ], JSON_UNESCAPED_SLASHES);
    }

    private function sanitizeSummary(string $summary): string
    {
        $cleaned = preg_replace('/\b(malaria|typhoid|dengue|cholera|covid|covid-19|influenza|flu|tuberculosis|tb|hiv|aids)\b/i', 'possible infection', $summary);

        return $cleaned !== null && $cleaned !== ''
            ? $cleaned
            : 'Possible non-specific condition. Monitor and hydrate.';
    }

    private function fallbackResult(): TriageResult
    {
        return new TriageResult(
            urgencyLevel: 1,
            summary: 'Possible non-specific condition. Monitor and hydrate.',
            careInstructions: ['Hydrate well', 'Rest', 'Escalate if symptoms worsen'],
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
            'agent_name' => 'triage-agent',
            'actor_type' => 'system',
            'actor_id' => null,
            'action' => $action,
            'reason' => 'AI triage processing snapshot.',
            'input_payload' => [
                'symptoms_count' => count($context->symptoms),
                'patient_attribute_keys' => array_keys($context->patientAttributes),
            ],
            'output_payload' => $payload,
            'occurred_at' => now(),
        ]);
    }
}
