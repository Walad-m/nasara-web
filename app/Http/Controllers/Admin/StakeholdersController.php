<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AgentInteraction;
use App\Models\User;
use App\Notifications\StakeholderApprovalNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class StakeholdersController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $status = (string) $request->string('status', 'pending');
        $role = (string) $request->string('role', 'all');
        $query = trim((string) $request->string('q', ''));

        if (! in_array($status, ['pending', 'approved'], true)) {
            $status = 'pending';
        }

        if (! in_array($role, ['all', 'provider', 'rider'], true)) {
            $role = 'all';
        }

        $stakeholdersQuery = User::query()
            ->whereIn('role', ['provider', 'rider']);

        if ($status === 'pending') {
            $stakeholdersQuery->whereNull('stakeholder_approved_at');
        } else {
            $stakeholdersQuery->whereNotNull('stakeholder_approved_at');
        }

        if ($role !== 'all') {
            $stakeholdersQuery->where('role', $role);
        }

        if ($query !== '') {
            $stakeholdersQuery->where(function ($inner) use ($query): void {
                $inner->where('name', 'like', "%{$query}%")
                    ->orWhere('email', 'like', "%{$query}%");
            });
        }

        $stakeholders = $stakeholdersQuery
            ->latest('id')
            ->limit(100)
            ->get();

        return Inertia::render('admin/stakeholders', [
            'filters' => [
                'status' => $status,
                'role' => $role,
                'q' => $query,
            ],
            'totals' => [
                'pending' => User::query()
                    ->whereIn('role', ['provider', 'rider'])
                    ->whereNull('stakeholder_approved_at')
                    ->count(),
                'approved' => User::query()
                    ->whereIn('role', ['provider', 'rider'])
                    ->whereNotNull('stakeholder_approved_at')
                    ->count(),
            ],
            'stakeholders' => $stakeholders->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'approvedAt' => $user->stakeholder_approved_at?->toIso8601String(),
                'createdAt' => $user->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    public function approve(Request $request, User $user): RedirectResponse
    {
        if (! in_array($user->role, ['provider', 'rider'], true)) {
            return to_route('admin.stakeholders');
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
                'reason' => 'Admin approved stakeholder account from stakeholders page.',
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

        return to_route('admin.stakeholders');
    }

    public function revoke(Request $request, User $user): RedirectResponse
    {
        if (! in_array($user->role, ['provider', 'rider'], true)) {
            return to_route('admin.stakeholders');
        }

        if ($user->stakeholder_approved_at !== null) {
            $user->update([
                'stakeholder_approved_at' => null,
            ]);

            $user->notify(new StakeholderApprovalNotification(
                'revoked',
                (string) $request->user()?->name,
            ));

            AgentInteraction::create([
                'interaction_id' => (string) Str::uuid(),
                'order_id' => null,
                'agent_name' => 'admin-agent',
                'actor_type' => 'user',
                'actor_id' => $request->user()?->id,
                'action' => 'admin.stakeholder.revoke',
                'reason' => 'Admin revoked stakeholder approval from stakeholders page.',
                'input_payload' => [
                    'stakeholder_user_id' => $user->id,
                    'stakeholder_role' => $user->role,
                ],
                'output_payload' => [
                    'stakeholder_approved_at' => null,
                ],
                'occurred_at' => now(),
            ]);
        }

        return to_route('admin.stakeholders');
    }
}
