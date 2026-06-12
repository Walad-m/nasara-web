<?php

namespace App\Agents\Contracts;

use App\Agents\DTO\CaseContext;
use App\Agents\DTO\OrchestrationResult;

interface OrchestratorAgent
{
    public function handle(CaseContext $context): OrchestrationResult;
}
