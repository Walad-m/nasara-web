<?php

namespace App\Jobs;

use App\Models\AgentInteraction;
use App\Models\OrderRequest;
use App\Services\Orchestration\ProviderRouter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Throwable;

class ReassignBlockedOrder implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries;

    public int $timeout;

    public function __construct(public readonly int $orderRequestId)
    {
        $this->tries = (int) config('sla.reassignment_tries', 3);
        $this->timeout = (int) config('sla.reassignment_timeout_seconds', 30);
    }

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        /** @var array<int, int> $backoff */
        $backoff = config('sla.reassignment_backoff_seconds', [10, 30, 60]);

        return $backoff;
    }

    public function handle(ProviderRouter $router): void
    {
        $orderRequest = OrderRequest::find($this->orderRequestId);

        if (! $orderRequest || $orderRequest->status !== 'reroute_pending') {
            return;
        }

        $assignment = $router->reassign($orderRequest);

        AgentInteraction::create([
            'interaction_id' => (string) Str::uuid(),
            'order_id' => $orderRequest->order_id,
            'agent_name' => 'orchestrator',
            'actor_type' => 'system',
            'actor_id' => null,
            'action' => 'orchestration.provider_reassignment.created',
            'reason' => 'Conflict protocol triggered provider reassignment job.',
            'input_payload' => [
                'order_request_id' => $orderRequest->id,
            ],
            'output_payload' => [
                'provider_assignment_id' => $assignment->id,
                'due_at' => optional($assignment->due_at)->toIso8601String(),
            ],
            'occurred_at' => now(),
        ]);
    }

    public function failed(Throwable $exception): void
    {
        $orderRequest = OrderRequest::find($this->orderRequestId);

        if (! $orderRequest) {
            return;
        }

        $metadata = (array) ($orderRequest->metadata ?? []);
        $metadata['dead_letter'] = [
            'job' => self::class,
            'failed_at' => now()->toIso8601String(),
            'message' => $exception->getMessage(),
        ];

        $orderRequest->update([
            'status' => 'reroute_failed',
            'metadata' => $metadata,
        ]);

        AgentInteraction::create([
            'interaction_id' => (string) Str::uuid(),
            'order_id' => $orderRequest->order_id,
            'agent_name' => 'orchestrator',
            'actor_type' => 'system',
            'actor_id' => null,
            'action' => 'orchestration.provider_reassignment.failed',
            'reason' => 'Provider reassignment entered dead-letter handling after retries were exhausted.',
            'input_payload' => [
                'order_request_id' => $orderRequest->id,
            ],
            'output_payload' => [
                'status' => $orderRequest->status,
                'dead_letter' => $metadata['dead_letter'],
            ],
            'occurred_at' => now(),
        ]);
    }
}
