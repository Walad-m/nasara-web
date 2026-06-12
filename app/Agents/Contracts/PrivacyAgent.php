<?php

namespace App\Agents\Contracts;

use App\Agents\DTO\CaseContext;

interface PrivacyAgent
{
    public function minimize(CaseContext $context): CaseContext;

    public function generateOrderId(): string;
}
