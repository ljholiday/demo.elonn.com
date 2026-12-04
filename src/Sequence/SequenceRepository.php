<?php

declare(strict_types=1);

namespace App\Sequence;

/**
 * v1 scope (decision.androidxr_presentation_sequence_architecture_20261203, agents.elonn.com
 * #914): exactly one fixed demonstration. No persistence, no selection among several --
 * static fixture content, same as InvestorPitchSequence itself. A second demonstration is
 * additional content here, not a Runtime change.
 */
final class SequenceRepository
{
    public function investorPitch(): array
    {
        return [
            'id' => InvestorPitchSequence::id(),
            'required_capabilities' => InvestorPitchSequence::requiredCapabilities(),
            'steps' => InvestorPitchSequence::steps(),
        ];
    }
}
