<?php

namespace App\Events;

use App\Models\OrderRequest;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SafetyWarningIgnored
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly OrderRequest $orderRequest,
        public readonly int $actorId,
        public readonly ?string $reason = null,
    ) {
    }
}
