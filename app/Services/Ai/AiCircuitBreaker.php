<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Cache;

class AiCircuitBreaker
{
    public function reset(string $agentKey): void
    {
        Cache::forget($this->failureCountKey($agentKey));
        Cache::forget($this->openUntilKey($agentKey));
    }

    public function resetAll(): void
    {
        $this->reset('triage');
        $this->reset('safety');
    }

    /**
     * @return array{is_open: bool, failure_count: int, open_until: string|null}
     */
    public function status(string $agentKey): array
    {
        $failureCount = (int) Cache::get($this->failureCountKey($agentKey), 0);
        $untilRaw = Cache::get($this->openUntilKey($agentKey));
        $untilTimestamp = (is_int($untilRaw) || (is_string($untilRaw) && ctype_digit($untilRaw)))
            ? (int) $untilRaw
            : null;

        $isOpen = $untilTimestamp !== null && now()->timestamp < $untilTimestamp;

        return [
            'is_open' => $isOpen,
            'failure_count' => $failureCount,
            'open_until' => $untilTimestamp !== null ? now()->setTimestamp($untilTimestamp)->toIso8601String() : null,
        ];
    }

    public function canAttempt(string $agentKey): bool
    {
        return ! $this->status($agentKey)['is_open'];
    }

    public function recordSuccess(string $agentKey): void
    {
        Cache::forget($this->failureCountKey($agentKey));
        Cache::forget($this->openUntilKey($agentKey));
    }

    public function recordFailure(string $agentKey): bool
    {
        $failureThreshold = (int) config('agents.ai.circuit_breaker.failure_threshold', 3);
        $cooldownSeconds = (int) config('agents.ai.circuit_breaker.cooldown_seconds', 60);

        $count = (int) Cache::get($this->failureCountKey($agentKey), 0) + 1;
        Cache::put($this->failureCountKey($agentKey), $count, $cooldownSeconds + 300);

        if ($count < $failureThreshold) {
            return false;
        }

        Cache::put($this->openUntilKey($agentKey), now()->timestamp + $cooldownSeconds, $cooldownSeconds);

        return true;
    }

    private function failureCountKey(string $agentKey): string
    {
        return "ai_cb:{$agentKey}:failures";
    }

    private function openUntilKey(string $agentKey): string
    {
        return "ai_cb:{$agentKey}:open_until";
    }
}
