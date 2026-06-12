<?php

namespace App\Agents\Implementations;

use App\Agents\Contracts\SafetyAgent;
use App\Agents\DTO\CaseContext;
use App\Agents\DTO\SafetyResult;

class NullSafetyAgent implements SafetyAgent
{
    public function evaluate(CaseContext $context): SafetyResult
    {
        return new SafetyResult(
            hasBlockingAlerts: false,
            alerts: [],
        );
    }
}
