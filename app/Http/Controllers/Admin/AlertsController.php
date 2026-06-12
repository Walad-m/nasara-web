<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ReassignBlockedOrder;
use App\Models\AgentInteraction;
use App\Models\DeliveryAssignment;
use App\Models\ProviderAssignment;
use App\Models\User;
use App\Notifications\StakeholderApprovalNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AlertsController extends Controller
{
    public function __invoke(): Response
    {
        $providerStalled = ProviderAssignment::query()
            ->with('orderRequest')
            ->whereIn('status', ['assigned', 'pending_acceptance'])
            ->whereNotNull('due_at')
            ->where('due_at', '<=', now())
            ->latest('id')
            ->limit(50)
            ->get();

        $riderStalled = DeliveryAssignment::query()
            ->with('orderRequest')
            ->whereIn('status', ['assigned', 'pending_acceptance'])
            ->whereNotNull('due_at')
            ->where('due_at', '<=', now())
            ->latest('id')
            ->limit(50)
            ->get();

        $pendingStakeholders = User::query()
            ->whereIn('role', ['provider', 'rider'])
            ->whereNull('stakeholder_approved_at')
            ->latest('id')
            ->limit(50)
            ->get();

        return Inertia::render('admin/alerts', [
            'totals' => [
                'provider' => $providerStalled->count(),
                'rider' => $riderStalled->count(),
                'pendingStakeholders' => $pendingStakeholders->count(),
            ],
            'providerStalled' => $providerStalled->map(fn (ProviderAssignment $assignment): array => [
                'id' => $assignment->id,
                'status' => $assignment->status,
                'dueAt' => $assignment->due_at?->toIso8601String(),
                'orderId' => $assignment->orderRequest?->order_id,
            ])->values(),
            'riderStalled' => $riderStalled->map(fn (DeliveryAssignment $assignment): array => [
                'id' => $assignment->id,
                'status' => $assignment->status,
                'dueAt' => $assignment->due_at?->toIso8601String(),
                'orderId' => $assignment->orderRequest?->order_id,
            ])->values(),
            'pendingStakeholders' => $pendingStakeholders->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'createdAt' => $user->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    public function approveStakeholder(Request $request, User $user): RedirectResponse
    {
        if (! in_array($user->role, ['provider', 'rider'], true)) {
            return to_route('admin.alerts');
        }

        if ($user->stakeholder_approved_at === null) {
            $user->update([
                'stakeholder_approved_at' => now(),
            ]);

            $user->notify(new StakeholderApprovalNotification(
                'approved',
                (string) $request->user()?->name,
            ));

            AgentInteraction::create([
                'interaction_id' => (string) Str::uuid(),
                'order_id' => null,
                'agent_name' => 'admin-agent',
                'actor_type' => 'user',
                'actor_id' => $request->user()?->id,
                'action' => 'admin.stakeholder.approve',
                'reason' => 'Admin approved stakeholder account from alerts page.',
                'input_payload' => [
                    'stakeholder_user_id' => $user->id,
                    'stakeholder_role' => $user->role,
                ],
                'output_payload' => [
                    'stakeholder_approved_at' => $user->fresh()?->stakeholder_approved_at?->toIso8601String(),
                ],
                'occurred_at' => now(),
            ]);
        }

        return to_route('admin.alerts');
    }

    public function reassignProvider(Request $request, ProviderAssignment $assignment): RedirectResponse
    {
        $order = $assignment->orderRequest;

        if (! $order) {
            return to_route('admin.alerts');
        }

        $assignment->update(['status' => 'timed_out']);
        $order->update(['status' => 'reroute_pending']);

        ReassignBlockedOrder::dispatch($order->id)
            ->onQueue((string) config('sla.reassignment_queue', 'orchestration'));

        AgentInteraction::create([
            'interaction_id' => (string) Str::uuid(),
            'order_id' => $order->order_id,
            'agent_name' => 'admin-agent',
            'actor_type' => 'user',
            'actor_id' => $request->user()?->id,
            'action' => 'admin.provider_assignment.reassign_now',
            'reason' => 'Admin triggered immediate provider reassignment from alerts page.',
            'input_payload' => [
                'provider_assignment_id' => $assignment->id,
            ],
            'output_payload' => [
                'provider_assignment_status' => 'timed_out',
                'order_status' => 'reroute_pending',
            ],
            'occurred_at' => now(),
        ]);

        return to_route('admin.alerts');
    }

    public function reassignRider(Request $request, DeliveryAssignment $assignment): RedirectResponse
    {
        $order = $assignment->orderRequest;

        if (! $order) {
            return to_route('admin.alerts');
        }

        $assignment->update(['status' => 'timed_out']);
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
            'actor_type' => 'user',
            'actor_id' => $request->user()?->id,
            'action' => 'admin.rider_assignment.reassign_now',
            'reason' => 'Admin triggered immediate rider reassignment from alerts page.',
            'input_payload' => [
                'delivery_assignment_id' => $assignment->id,
            ],
            'output_payload' => [
                'delivery_assignment_status' => 'timed_out',
                'order_status' => 'delivery_reroute_pending',
            ],
            'occurred_at' => now(),
        ]);

        return to_route('admin.alerts');
    }
}
