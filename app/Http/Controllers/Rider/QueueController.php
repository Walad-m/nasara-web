<?php

namespace App\Http\Controllers\Rider;

use App\Http\Controllers\Controller;
use App\Models\AgentInteraction;
use App\Models\DeliveryAssignment;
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

        $openPool = DeliveryAssignment::query()
            ->with('orderRequest')
            ->whereNull('rider_user_id')
            ->where('status', 'pending_acceptance')
            ->latest('id')
            ->limit(25)
            ->get();

        $myAssignments = DeliveryAssignment::query()
            ->with('orderRequest')
            ->where('rider_user_id', $user?->id)
            ->whereIn('status', ['assigned', 'pending_acceptance'])
            ->latest('id')
            ->limit(25)
            ->get();

        return Inertia::render('rider/queue', [
            'openPool' => $openPool->map(fn (DeliveryAssignment $assignment): array => [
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
            'myAssignments' => $myAssignments->map(fn (DeliveryAssignment $assignment): array => [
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
        ]);
    }

    public function accept(Request $request, DeliveryAssignment $assignment): RedirectResponse
    {
        $user = $request->user();

        if ($assignment->rider_user_id !== null && $assignment->rider_user_id !== $user?->id) {
            abort(403);
        }

        $assignment->update([
            'rider_user_id' => $user?->id,
            'status' => 'assigned',
        ]);

        $assignment->orderRequest?->update(['status' => 'delivery_assigned']);

        AgentInteraction::create([
            'interaction_id' => (string) Str::uuid(),
            'order_id' => $assignment->orderRequest?->order_id,
            'agent_name' => 'rider-queue',
            'actor_type' => 'user',
            'actor_id' => $user?->id,
            'action' => 'rider.assignment.accepted',
            'reason' => 'Rider accepted delivery assignment from queue.',
            'input_payload' => ['delivery_assignment_id' => $assignment->id],
            'output_payload' => ['status' => 'assigned'],
            'occurred_at' => now(),
        ]);

        return to_route('rider.queue');
    }

    public function decline(Request $request, DeliveryAssignment $assignment): RedirectResponse
    {
        $user = $request->user();

        if ($assignment->rider_user_id !== $user?->id) {
            abort(403);
        }

        $assignment->update([
            'status' => 'declined',
        ]);

        if ($assignment->orderRequest) {
            $assignment->orderRequest->update(['status' => 'delivery_reroute_pending']);

            DeliveryAssignment::create([
                'order_request_id' => $assignment->orderRequest->id,
                'rider_user_id' => null,
                'status' => 'pending_acceptance',
                'assigned_at' => now(),
                'due_at' => now()->addMinutes((int) config('sla.rider_assignment_minutes', 10)),
            ]);
        }

        AgentInteraction::create([
            'interaction_id' => (string) Str::uuid(),
            'order_id' => $assignment->orderRequest?->order_id,
            'agent_name' => 'rider-queue',
            'actor_type' => 'user',
            'actor_id' => $user?->id,
            'action' => 'rider.assignment.declined',
            'reason' => 'Rider declined assignment and requested reassignment.',
            'input_payload' => ['delivery_assignment_id' => $assignment->id],
            'output_payload' => ['status' => 'declined'],
            'occurred_at' => now(),
        ]);

        return to_route('rider.queue');
    }
}
