<?php

declare(strict_types=1);

namespace App\Sequence;

/**
 * Selects the beat list matching the calling Runtime's declared capabilities, and locates a
 * beat's position within either list by id. Both scripts remain static fixture content -- no
 * persistence, no selection state kept here between calls.
 */
final class SequenceRepository
{
    /**
     * @param array<string, mixed> $capabilities
     * @return array{id: string, steps: list<array<string, mixed>>}
     */
    public function scriptForRuntime(array $capabilities): array
    {
        $class = ($capabilities['spatial_ui'] ?? false) === true
            ? GuidedWalkthrough::class
            : GuidedWalkthroughWeb::class;

        return ['id' => $class::id(), 'steps' => $class::steps()];
    }

    /**
     * @param list<array<string, mixed>> $steps
     */
    public function positionOf(array $steps, string $beatId): ?int
    {
        foreach ($steps as $index => $step) {
            if ((string) ($step['id'] ?? '') === $beatId) {
                return $index;
            }
        }

        return null;
    }
}
