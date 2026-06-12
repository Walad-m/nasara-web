<?php

namespace App\Agents\Contracts;

use App\Agents\DTO\CaseContext;
use App\Agents\DTO\TriageResult;

interface TriageAgent
{
    public function assess(CaseContext $context): TriageResult;
}
