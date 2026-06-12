<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property string $orderId
 * @property \App\Agents\DTO\TriageResult $triage
 * @property \App\Agents\DTO\SafetyResult $safety
 * @property string $nextAction
 */
class CaseIntakeResource extends JsonResource
{
    /**
     * Disable the default "data" envelope for this response.
     *
     * @var string|null
     */
    public static $wrap = null;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'order_id' => $this->orderId,
            'triage_level' => $this->triage->urgencyLevel,
            'triage_summary' => $this->triage->summary,
            'has_blocking_alerts' => $this->safety->hasBlockingAlerts,
            'alerts' => $this->safety->alerts,
            'next_action' => $this->nextAction,
        ];
    }
}
