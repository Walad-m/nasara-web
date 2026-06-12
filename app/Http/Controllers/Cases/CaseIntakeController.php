<?php

namespace App\Http\Controllers\Cases;

use App\Agents\Contracts\OrchestratorAgent;
use App\Agents\DTO\CaseContext;
use App\Events\SafetyWarningIgnored;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cases\StoreCaseRequest;
use App\Http\Resources\CaseIntakeResource;
use App\Models\AgentInteraction;
use App\Models\OrderRequest;
use App\Models\SafetyAlert;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class CaseIntakeController extends Controller
{
    public function __invoke(StoreCaseRequest $request, OrchestratorAgent $orchestrator): JsonResponse
    {
        $minimizedAttributes = $request->attributes->get('minimized_patient_attributes', $request->input('patient_attributes', []));
        $overrideSafety = (bool) data_get($request->input('metadata', []), 'override_safety', false);
        $overrideReason = data_get($request->input('metadata', []), 'override_reason');

        $context = new CaseContext(
            patientProfileId: $request->integer('patient_profile_id') ?: null,
            orderId: null,
            patientAttributes: (array) $minimizedAttributes,
            symptoms: (array) $request->input('symptoms', []),
            metadata: (array) $request->input('metadata', []),
        );

        $result = $orchestrator->handle($context);

        $orderRequest = OrderRequest::create([
            'order_id' => $result->orderId,
            'patient_profile_id' => $context->patientProfileId,
            'created_by' => $request->user()?->id,
            'triage_level' => $result->triage->urgencyLevel,
            'status' => $result->safety->hasBlockingAlerts ? 'blocked' : 'accepted',
            'summary' => $result->triage->summary,
            'metadata' => [
                'next_action' => $result->nextAction,
                'orchestrator_metadata' => $result->metadata,
                'minimized_patient_attributes' => $minimizedAttributes,
            ],
        ]);

        foreach ($result->safety->alerts as $alert) {
            SafetyAlert::create([
                'order_request_id' => $orderRequest->id,
                'severity' => (string) ($alert['severity'] ?? 'warning'),
                'code' => (string) ($alert['code'] ?? 'unspecified'),
                'message' => (string) ($alert['message'] ?? 'Safety alert raised.'),
                'supporting_data' => (array) ($alert['supporting_data'] ?? []),
            ]);
        }

        AgentInteraction::create([
            'interaction_id' => (string) Str::uuid(),
            'order_id' => $result->orderId,
            'agent_name' => 'orchestrator',
            'actor_type' => 'user',
            'actor_id' => $request->user()?->id,
            'action' => 'case.intake.processed',
            'reason' => 'Initial intake routed through orchestrator with privacy minimization.',
            'input_payload' => [
                'symptoms' => $context->symptoms,
                'patient_attributes' => $minimizedAttributes,
            ],
            'output_payload' => [
                'triage_level' => $result->triage->urgencyLevel,
                'has_blocking_alerts' => $result->safety->hasBlockingAlerts,
                'next_action' => $result->nextAction,
            ],
            'occurred_at' => now(),
        ]);

        if ($result->safety->hasBlockingAlerts && $overrideSafety && $request->user() !== null) {
            SafetyWarningIgnored::dispatch($orderRequest, $request->user()->id, is_string($overrideReason) ? $overrideReason : null);
        }

        return (new CaseIntakeResource($result))
            ->response()
            ->setStatusCode(201);
    }
}
