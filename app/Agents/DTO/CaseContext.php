<?php

namespace App\Agents\DTO;

final readonly class CaseContext
{
    /**
     * @param  array<string, mixed>  $patientAttributes
     * @param  array<int, string>  $symptoms
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public ?int $patientProfileId,
        public ?string $orderId,
        public array $patientAttributes,
        public array $symptoms,
        public array $metadata = [],
    ) {
    }
}
