<?php

namespace App\Agents\Contracts;

use App\Agents\DTO\CaseContext;
use App\Agents\DTO\SafetyResult;

interface SafetyAgent
{
    public function evaluate(CaseContext $context): SafetyResult;
}
