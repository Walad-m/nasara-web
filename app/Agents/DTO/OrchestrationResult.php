<?php

namespace App\Agents\DTO;

final readonly class OrchestrationResult
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public string $orderId,
        public TriageResult $triage,
        public SafetyResult $safety,
        public string $nextAction,
        public array $metadata = [],
    ) {
    }
}
