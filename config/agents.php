<?php

return [
    'enabled' => env('AGENTS_ENABLED', true),

    'ai' => [
        'enabled' => env('AGENT_AI_ENABLED', false),
        'provider' => env('AGENT_AI_PROVIDER', 'gemini'),
        'circuit_breaker' => [
            'failure_threshold' => (int) env('AGENT_AI_CB_FAILURE_THRESHOLD', 3),
            'cooldown_seconds' => (int) env('AGENT_AI_CB_COOLDOWN_SECONDS', 60),
        ],
    ],

    'timeouts' => [
        'orchestrator_seconds' => (int) env('AGENT_ORCHESTRATOR_TIMEOUT', 8),
        'triage_seconds' => (int) env('AGENT_TRIAGE_TIMEOUT', 5),
        'safety_seconds' => (int) env('AGENT_SAFETY_TIMEOUT', 5),
        'privacy_seconds' => (int) env('AGENT_PRIVACY_TIMEOUT', 3),
    ],

    'retries' => [
        'orchestrator' => (int) env('AGENT_ORCHESTRATOR_RETRIES', 1),
        'triage' => (int) env('AGENT_TRIAGE_RETRIES', 1),
        'safety' => (int) env('AGENT_SAFETY_RETRIES', 1),
        'privacy' => (int) env('AGENT_PRIVACY_RETRIES', 0),
    ],
];
