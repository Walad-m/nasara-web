<?php

namespace App\Agents\Implementations;

use App\Agents\Contracts\OrchestratorAgent;
use App\Agents\Contracts\PrivacyAgent;
use App\Agents\Contracts\SafetyAgent;
use App\Agents\Contracts\TriageAgent;
use App\Agents\DTO\CaseContext;
use App\Agents\DTO\OrchestrationResult;

class NullOrchestratorAgent implements OrchestratorAgent
{
    public function __construct(
        private readonly TriageAgent $triage,
        private readonly SafetyAgent $safety,
        private readonly PrivacyAgent $privacy,
    ) {
    }

    public function handle(CaseContext $context): OrchestrationResult
    {
        $orderId = $context->orderId ?? $this->privacy->generateOrderId();

        $minimizedContext = $this->privacy->minimize(new CaseContext(
            patientProfileId: $context->patientProfileId,
            orderId: $orderId,
            patientAttributes: $context->patientAttributes,
            symptoms: $context->symptoms,
            metadata: $context->metadata,
        ));

        $triage = $this->triage->assess($minimizedContext);
        $safety = $this->safety->evaluate($minimizedContext);

        return new OrchestrationResult(
            orderId: $orderId,
            triage: $triage,
            safety: $safety,
            nextAction: $safety->hasBlockingAlerts ? 'block_and_reroute' : 'continue',
            metadata: [
                'agent' => 'null-orchestrator',
            ],
        );
    }
}
