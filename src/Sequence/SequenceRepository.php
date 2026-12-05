<?php

declare(strict_types=1);

namespace App\Sequence;

/**
 * Serves exactly one fixed demonstration. No persistence, no selection among several --
 * static fixture content, same as GuidedWalkthrough itself. A second demonstration is
 * additional content here, not a Runtime change.
 */
final class SequenceRepository
{
    public function guidedWalkthrough(): array
    {
        return [
            'id' => GuidedWalkthrough::id(),
            'required_capabilities' => GuidedWalkthrough::requiredCapabilities(),
            'steps' => GuidedWalkthrough::steps(),
        ];
    }
}
