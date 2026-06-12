<?php

namespace App\Jobs;

use App\Models\AgentInteraction;
use App\Models\DeliveryAssignment;
use App\Models\ProviderAssignment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class MonitorSlaBreaches implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $this->handleProviderStalls();
        $this->handleRiderStalls();
    }

    private function handleProviderStalls(): void
    {
        ProviderAssignment::query()
            ->with('orderRequest')
            ->whereIn('status', ['assigned', 'pending_acceptance'])
            ->whereNotNull('due_at')
            ->where('due_at', '<=', now())
            ->get()
            ->each(function (ProviderAssignment $assignment): void {
                $assignment->update(['status' => 'timed_out']);

                $order = $assignment->orderRequest;

                if (! $order) {
                    return;
                }

                $order->update(['status' => 'reroute_pending']);

                ReassignBlockedOrder::dispatch($order->id)
                    ->onQueue((string) config('sla.reassignment_queue', 'orchestration'));

                AgentInteraction::create([
                    'interaction_id' => (string) Str::uuid(),
                    'order_id' => $order->order_id,
                    'agent_name' => 'admin-agent',
                    'actor_type' => 'system',
                    'actor_id' => null,
                    'action' => 'sla.provider_assignment.stalled',
                    'reason' => 'Provider assignment exceeded SLA and was marked timed out.',
                    'input_payload' => [
                        'provider_assignment_id' => $assignment->id,
                    ],
                    'output_payload' => [
                        'provider_assignment_status' => 'timed_out',
                        'order_status' => 'reroute_pending',
                    ],
                    'occurred_at' => now(),
                ]);
            });
    }

    private function handleRiderStalls(): void
    {
        DeliveryAssignment::query()
            ->with('orderRequest')
            ->whereIn('status', ['assigned', 'pending_acceptance'])
            ->whereNotNull('due_at')
            ->where('due_at', '<=', now())
            ->get()
            ->each(function (DeliveryAssignment $assignment): void {
                $assignment->update(['status' => 'timed_out']);

                $order = $assignment->orderRequest;

                if (! $order) {
                    return;
                }

                $order->update(['status' => 'delivery_reroute_pending']);

                $hasOpenDelivery = DeliveryAssignment::query()
                    ->where('order_request_id', $order->id)
                    ->whereNull('rider_user_id')
                    ->where('status', 'pending_acceptance')
                    ->exists();

                if (! $hasOpenDelivery) {
                    DeliveryAssignment::create([
                        'order_request_id' => $order->id,
                        'rider_user_id' => null,
                        'status' => 'pending_acceptance',
                        'assigned_at' => now(),
                        'due_at' => now()->addMinutes((int) config('sla.rider_assignment_minutes', 10)),
                    ]);
                }

                AgentInteraction::create([
                    'interaction_id' => (string) Str::uuid(),
                    'order_id' => $order->order_id,
                    'agent_name' => 'admin-agent',
                    'actor_type' => 'system',
                    'actor_id' => null,
                    'action' => 'sla.rider_assignment.stalled',
                    'reason' => 'Rider assignment exceeded SLA and was marked timed out.',
                    'input_payload' => [
                        'delivery_assignment_id' => $assignment->id,
                    ],
                    'output_payload' => [
                        'delivery_assignment_status' => 'timed_out',
                        'order_status' => 'delivery_reroute_pending',
                    ],
                    'occurred_at' => now(),
                ]);
            });
    }
}
