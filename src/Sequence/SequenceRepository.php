<?php

declare(strict_types=1);

namespace App\Sequence;

/**
 * Selects the beat list matching the calling Runtime's declared capabilities, and locates a
 * beat's position within a script's own fixed order by id. Both known scripts remain static
 * fixture content -- no persistence, no selection state kept here between calls.
 *
 * A script family (guided_walkthrough, investor_pitch) names two classes, spatial and flat;
 * each class's own id() is globally unique and namespaces every beat Object id DemoController
 * builds from it (DemoController::beatDataset()). Adding a new script means adding a new family
 * entry here and two new classes -- never touching the lookup logic below.
 */
final class SequenceRepository
{
    public const GUIDED_WALKTHROUGH = 'guided_walkthrough';
    public const INVESTOR_PITCH = 'investor_pitch';

    /** @var array<string, array{0: class-string, 1: class-string}> */
    private const FAMILIES = [
        self::GUIDED_WALKTHROUGH => [GuidedWalkthrough::class, GuidedWalkthroughWeb::class],
        self::INVESTOR_PITCH => [InvestorPitch::class, InvestorPitchWeb::class],
    ];

    /**
     * @param array<string, mixed> $capabilities
     * @return array{id: string, title: string, steps: list<array<string, mixed>>}
     */
    public function scriptForRuntime(array $capabilities, string $family = self::GUIDED_WALKTHROUGH): array
    {
        [$spatialClass, $webClass] = self::FAMILIES[$family];
        $class = ($capabilities['spatial_ui'] ?? false) === true ? $spatialClass : $webClass;

        return $this->describe($class);
    }

    /**
     * Recovers the exact script a beat Object id belongs to, searching every known script
     * regardless of family or Runtime variant -- a beat Object id already carries its own
     * script's id as a literal prefix (DemoController::beatDataset()), so the script in play for
     * demo.advance/demo.back is read from the id itself, not re-derived from the calling
     * Runtime's capabilities (which no longer uniquely identify one script once more than one
     * family exists). Null when the id belongs to no known script.
     *
     * @return array{id: string, title: string, steps: list<array<string, mixed>>}|null
     */
    public function scriptForObjectId(string $objectId): ?array
    {
        foreach (self::FAMILIES as $classes) {
            foreach ($classes as $class) {
                if (str_starts_with($objectId, $class::id() . ':')) {
                    return $this->describe($class);
                }
            }
        }

        return null;
    }

    /**
     * Every known script, spatial and flat variants alike -- used where a caller needs to see
     * every beat's narration regardless of which Runtime would ever request it (scripts/
     * publish-narration-audio.php), never by the request-serving path above, which only ever
     * needs the one script a given Call's capabilities or object_id resolves to.
     *
     * @return list<array{id: string, title: string, steps: list<array<string, mixed>>}>
     */
    public function allScripts(): array
    {
        $scripts = [];
        foreach (self::FAMILIES as $classes) {
            foreach ($classes as $class) {
                $scripts[] = $this->describe($class);
            }
        }

        return $scripts;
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

    /**
     * @param class-string<GuidedWalkthrough>|class-string<GuidedWalkthroughWeb>|class-string<InvestorPitch>|class-string<InvestorPitchWeb> $class
     * @return array{id: string, title: string, steps: list<array<string, mixed>>}
     */
    private function describe(string $class): array
    {
        return ['id' => $class::id(), 'title' => $class::title(), 'steps' => $class::steps()];
    }
}
