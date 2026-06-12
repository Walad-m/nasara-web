<?php

namespace App\Http\Controllers\Admin;

use App\Agents\Contracts\SafetyAgent;
use App\Agents\Contracts\TriageAgent;
use App\Http\Controllers\Controller;
use App\Models\AgentInteraction;
use App\Services\Ai\AiCircuitBreaker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AiStatusController extends Controller
{
    public function __invoke(AiCircuitBreaker $circuitBreaker): Response
    {
        $provider = (string) config('agents.ai.provider', 'gemini');
        $enabled = (bool) config('agents.ai.enabled', false);
        $keyConfigured = (string) config('services.gemini.api_key', '') !== '';

        return Inertia::render('admin/ai-status', [
            'ai' => [
                'enabled' => $enabled,
                'provider' => $provider,
                'geminiKeyConfigured' => $keyConfigured,
                'triageAgentClass' => app(TriageAgent::class)::class,
                'safetyAgentClass' => app(SafetyAgent::class)::class,
                'activeMode' => $enabled && $keyConfigured ? 'ai' : 'fallback',
                'circuitBreaker' => [
                    'triage' => $circuitBreaker->status('triage'),
                    'safety' => $circuitBreaker->status('safety'),
                ],
            ],
        ]);
    }

    public function resetBreaker(Request $request, string $agent, AiCircuitBreaker $circuitBreaker): RedirectResponse
    {
        abort_unless(in_array($agent, ['triage', 'safety', 'all'], true), 404);

        if ($agent === 'all') {
            $circuitBreaker->resetAll();
        } else {
            $circuitBreaker->reset($agent);
        }

        AgentInteraction::create([
            'interaction_id' => (string) Str::uuid(),
            'order_id' => null,
            'agent_name' => 'admin-agent',
            'actor_type' => 'user',
            'actor_id' => $request->user()?->id,
            'action' => 'admin.ai.breaker.reset',
            'reason' => 'Admin manually reset AI circuit breaker state.',
            'input_payload' => ['target' => $agent],
            'output_payload' => ['status' => 'reset'],
            'occurred_at' => now(),
        ]);

        return to_route('admin.ai-status');
    }
}
