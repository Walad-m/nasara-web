<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Jobs\ReassignBlockedOrder;
use App\Models\AgentInteraction;
use App\Models\OrderRequest;
use App\Models\ProviderAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class QueueController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $openPool = ProviderAssignment::query()
            ->with('orderRequest')
            ->whereNull('provider_user_id')
            ->where('status', 'pending_acceptance')
            ->latest('id')
            ->limit(25)
            ->get();

        $myAssignments = ProviderAssignment::query()
            ->with('orderRequest')
            ->where('provider_user_id', $user?->id)
            ->whereIn('status', ['assigned', 'pending_acceptance'])
            ->latest('id')
            ->limit(25)
            ->get();

        $recentIntakes = OrderRequest::query()
            ->whereIn('status', ['accepted', 'provider_assigned', 'reassigned_provider'])
            ->latest('id')
            ->limit(10)
            ->get();

        $claimableAssignmentIdsByOrder = ProviderAssignment::query()
            ->whereNull('provider_user_id')
            ->where('status', 'pending_acceptance')
            ->whereIn('order_request_id', $recentIntakes->pluck('id'))
            ->latest('id')
            ->get()
            ->keyBy('order_request_id')
            ->map(fn (ProviderAssignment $assignment): int => $assignment->id);

        return Inertia::render('provider/queue', [
            'openPool' => $openPool->map(fn (ProviderAssignment $assignment): array => [
                'id' => $assignment->id,
                'status' => $assignment->status,
                'assignedAt' => $assignment->assigned_at?->toIso8601String(),
                'dueAt' => $assignment->due_at?->toIso8601String(),
                'order' => [
                    'id' => $assignment->orderRequest?->id,
                    'orderId' => $assignment->orderRequest?->order_id,
                    'triageLevel' => $assignment->orderRequest?->triage_level,
                    'status' => $assignment->orderRequest?->status,
                ],
            ])->values(),
            'myAssignments' => $myAssignments->map(fn (ProviderAssignment $assignment): array => [
                'id' => $assignment->id,
                'status' => $assignment->status,
                'assignedAt' => $assignment->assigned_at?->toIso8601String(),
                'dueAt' => $assignment->due_at?->toIso8601String(),
                'order' => [
                    'id' => $assignment->orderRequest?->id,
                    'orderId' => $assignment->orderRequest?->order_id,
                    'triageLevel' => $assignment->orderRequest?->triage_level,
                    'status' => $assignment->orderRequest?->status,
                ],
            ])->values(),
            'recentIntakes' => $recentIntakes->map(fn (OrderRequest $order): array => [
                'id' => $order->id,
                'orderId' => $order->order_id,
                'triageLevel' => $order->triage_level,
                'status' => $order->status,
                'summary' => $order->summary,
                'createdAt' => $order->created_at?->toIso8601String(),
                'claimAssignmentId' => $claimableAssignmentIdsByOrder->get($order->id),
            ])->values(),
        ]);
    }

    public function accept(Request $request, ProviderAssignment $assignment): RedirectResponse
    {
        $user = $request->user();

        if ($assignment->provider_user_id !== null && $assignment->provider_user_id !== $user?->id) {
            abort(403);
        }

        $assignment->update([
            'provider_user_id' => $user?->id,
            'status' => 'assigned',
        ]);

        AgentInteraction::create([
            'interaction_id' => (string) Str::uuid(),
            'order_id' => $assignment->orderRequest?->order_id,
            'agent_name' => 'provider-queue',
            'actor_type' => 'user',
            'actor_id' => $user?->id,
            'action' => 'provider.assignment.accepted',
            'reason' => 'Provider accepted assignment from queue.',
            'input_payload' => ['provider_assignment_id' => $assignment->id],
            'output_payload' => ['status' => 'assigned'],
            'occurred_at' => now(),
        ]);

        return to_route('provider.queue');
    }

    public function decline(Request $request, ProviderAssignment $assignment): RedirectResponse
    {
        $user = $request->user();

        if ($assignment->provider_user_id !== $user?->id) {
            abort(403);
        }

        $assignment->update([
            'status' => 'declined',
        ]);

        if ($assignment->orderRequest) {
            $assignment->orderRequest->update(['status' => 'reroute_pending']);

            ReassignBlockedOrder::dispatch($assignment->orderRequest->id)
                ->onQueue((string) config('sla.reassignment_queue', 'orchestration'));
        }

        AgentInteraction::create([
            'interaction_id' => (string) Str::uuid(),
            'order_id' => $assignment->orderRequest?->order_id,
            'agent_name' => 'provider-queue',
            'actor_type' => 'user',
            'actor_id' => $user?->id,
            'action' => 'provider.assignment.declined',
            'reason' => 'Provider declined assignment and requested reroute.',
            'input_payload' => ['provider_assignment_id' => $assignment->id],
            'output_payload' => ['status' => 'declined'],
            'occurred_at' => now(),
        ]);

        return to_route('provider.queue');
    }
}
