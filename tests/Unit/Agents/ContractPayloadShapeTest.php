<?php

use App\Agents\DTO\CaseContext;
use App\Agents\Implementations\NullOrchestratorAgent;
use App\Agents\Implementations\NullPrivacyAgent;
use App\Agents\Implementations\NullSafetyAgent;
use App\Agents\Implementations\NullTriageAgent;

test('privacy agent minimizes payload to allowed fields', function () {
    $privacy = new NullPrivacyAgent();

    $context = new CaseContext(
        patientProfileId: 1,
        orderId: null,
        patientAttributes: [
            'age' => 24,
            'weight_kg' => 52,
            'allergies' => ['penicillin'],
            'email' => 'sensitive@example.com',
        ],
        symptoms: ['fever'],
    );

    $minimized = $privacy->minimize($context);

    expect($minimized->patientAttributes)->toHaveKeys(['age', 'weight_kg', 'allergies']);
    expect($minimized->patientAttributes)->not()->toHaveKey('email');
});

test('orchestrator returns typed orchestration payload', function () {
    $orchestrator = new NullOrchestratorAgent(
        triage: new NullTriageAgent(),
        safety: new NullSafetyAgent(),
        privacy: new NullPrivacyAgent(),
    );

    $context = new CaseContext(
        patientProfileId: 1,
        orderId: null,
        patientAttributes: ['age' => 30, 'weight_kg' => 60],
        symptoms: ['headache'],
    );

    $result = $orchestrator->handle($context);

    expect($result->orderId)->toStartWith('ORD-');
    expect($result->triage->urgencyLevel)->toBeInt();
    expect($result->safety->hasBlockingAlerts)->toBeBool();
    expect($result->nextAction)->toBeString();
});
