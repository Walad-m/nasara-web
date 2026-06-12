<?php

namespace App\Listeners;

use App\Actions\Safety\HandleIgnoredSafetyWarning;
use App\Events\SafetyWarningIgnored;
use App\Jobs\ReassignBlockedOrder;
use App\Models\AgentInteraction;
use Illuminate\Support\Str;

class ProcessIgnoredSafetyWarning
{
    public function __construct(private readonly HandleIgnoredSafetyWarning $handler)
    {
    }

    public function handle(SafetyWarningIgnored $event): void
    {
        $updated = $this->handler->execute(
            orderRequest: $event->orderRequest,
            actorId: $event->actorId,
            reason: $event->reason,
        );

        AgentInteraction::create([
            'interaction_id' => (string) Str::uuid(),
            'order_id' => $updated->order_id,
            'agent_name' => 'safety-agent',
            'actor_type' => 'user',
            'actor_id' => $event->actorId,
            'action' => 'safety.warning_ignored.conflict_protocol_triggered',
            'reason' => $event->reason ?? 'Safety warning was ignored and reroute protocol was triggered.',
            'input_payload' => [
                'order_request_id' => $updated->id,
                'prior_status' => 'blocked',
            ],
            'output_payload' => [
                'new_status' => $updated->status,
                'conflict_protocol' => $updated->metadata['conflict_protocol'] ?? [],
            ],
            'occurred_at' => now(),
        ]);

        ReassignBlockedOrder::dispatch($updated->id)
            ->onQueue((string) config('sla.reassignment_queue', 'orchestration'));
    }
}
