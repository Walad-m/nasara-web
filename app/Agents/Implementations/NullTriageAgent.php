<?php

namespace App\Agents\Implementations;

use App\Agents\Contracts\TriageAgent;
use App\Agents\DTO\CaseContext;
use App\Agents\DTO\TriageResult;

class NullTriageAgent implements TriageAgent
{
    public function assess(CaseContext $context): TriageResult
    {
        return new TriageResult(
            urgencyLevel: 1,
            summary: 'Possible non-specific condition. Monitor and hydrate.',
            careInstructions: ['Hydrate well', 'Rest', 'Escalate if symptoms worsen'],
        );
    }
}
