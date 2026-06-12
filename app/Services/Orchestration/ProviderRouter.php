<?php

namespace App\Services\Orchestration;

use App\Models\OrderRequest;
use App\Models\ProviderAssignment;
use App\Models\User;

class ProviderRouter
{
    public function reassign(OrderRequest $orderRequest): ProviderAssignment
    {
        $provider = $this->pickProvider();

        $assignment = ProviderAssignment::create([
            'order_request_id' => $orderRequest->id,
            'provider_user_id' => $provider?->id,
            'status' => $provider ? 'assigned' : 'pending_acceptance',
            'assigned_at' => now(),
            'due_at' => now()->addMinutes((int) config('sla.provider_assignment_minutes', 2)),
        ]);

        $metadata = (array) ($orderRequest->metadata ?? []);
        $metadata['provider_routing'] = [
            'provider_user_id' => $provider?->id,
            'selection_strategy' => 'least_active_assignments',
            'routed_at' => now()->toIso8601String(),
        ];

        $orderRequest->update([
            'status' => 'reassigned_provider',
            'metadata' => $metadata,
        ]);

        return $assignment;
    }

    private function pickProvider(): ?User
    {
        return User::query()
            ->where('role', 'provider')
            ->withCount([
                'providerAssignments as active_assignment_count' => function ($query): void {
                    $query->whereIn('status', ['assigned', 'pending_acceptance']);
                },
            ])
            ->orderBy('active_assignment_count')
            ->orderBy('id')
            ->first();
    }
}
