<?php

namespace App\Actions\Safety;

use App\Models\OrderRequest;

class HandleIgnoredSafetyWarning
{
    public function execute(OrderRequest $orderRequest, int $actorId, ?string $reason = null): OrderRequest
    {
        $metadata = (array) ($orderRequest->metadata ?? []);

        $metadata['conflict_protocol'] = [
            'appointment_cancelled' => true,
            'fulfillment_blocked' => true,
            'reroute_requested' => true,
            'triggered_by_user_id' => $actorId,
            'reason' => $reason,
            'triggered_at' => now()->toIso8601String(),
        ];

        $orderRequest->update([
            'status' => 'reroute_pending',
            'metadata' => $metadata,
        ]);

        return $orderRequest->refresh();
    }
}
