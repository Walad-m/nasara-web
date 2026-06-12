<?php

namespace App\Agents\DTO;

final readonly class TriageResult
{
    /**
     * @param  array<int, string>  $careInstructions
     */
    public function __construct(
        public int $urgencyLevel,
        public string $summary,
        public array $careInstructions = [],
    ) {
    }
}
