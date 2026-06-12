<?php

namespace App\Agents\Implementations;

use App\Agents\Contracts\PrivacyAgent;
use App\Agents\DTO\CaseContext;
use Illuminate\Support\Str;

class NullPrivacyAgent implements PrivacyAgent
{
    public function minimize(CaseContext $context): CaseContext
    {
        $allowed = ['age', 'weight_kg', 'allergies'];

        $minimizedAttributes = array_intersect_key(
            $context->patientAttributes,
            array_flip($allowed),
        );

        return new CaseContext(
            patientProfileId: $context->patientProfileId,
            orderId: $context->orderId,
            patientAttributes: $minimizedAttributes,
            symptoms: $context->symptoms,
            metadata: $context->metadata,
        );
    }

    public function generateOrderId(): string
    {
        return 'ORD-'.Str::upper(Str::random(12));
    }
}
