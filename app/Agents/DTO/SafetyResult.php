<?php

namespace App\Agents\DTO;

final readonly class SafetyResult
{
    /**
     * @param  array<int, array<string, mixed>>  $alerts
     */
    public function __construct(
        public bool $hasBlockingAlerts,
        public array $alerts = [],
    ) {
    }
}
