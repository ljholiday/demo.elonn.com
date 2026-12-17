<?php

declare(strict_types=1);

namespace App\Sequence;

/**
 * Looks up a script family's one canonical class, and locates a beat's position within a
 * script's own fixed order by id. Both known scripts remain static fixture content -- no
 * persistence, no selection state kept here between calls.
 *
 * A script family (guided_walkthrough, investor_pitch) names exactly one class, served to every
 * Runtime regardless of its declared capabilities; a Runtime renders whichever of a beat's
 * primitives it can and disregards the rest (dev.elonn canonical/object.md: a beat is a bag of
 * independent, optional primitives, never a cue-type enum one script is written against). Each
 * class's own id() is globally unique and namespaces every beat Object id DemoController builds
 * from it (DemoController::beatDataset()). Adding a new script means adding a new family entry
 * here and one new class -- never touching the lookup logic below.
 */
final class SequenceRepository
{
    public const GUIDED_WALKTHROUGH = 'guided_walkthrough';
    public const INVESTOR_PITCH = 'investor_pitch';

    /** @var array<string, class-string<GuidedWalkthrough>|class-string<InvestorPitch>> */
    private const FAMILIES = [
        self::GUIDED_WALKTHROUGH => GuidedWalkthrough::class,
        self::INVESTOR_PITCH => InvestorPitch::class,
    ];

    /**
     * @return array{id: string, title: string, steps: list<array<string, mixed>>}
     */
    public function scriptForFamily(string $family = self::GUIDED_WALKTHROUGH): array
    {
        return $this->describe(self::FAMILIES[$family]);
    }

    /**
     * Recovers the exact script a beat Object id belongs to, searching every known family -- a
     * beat Object id already carries its own script's id as a literal prefix
     * (DemoController::beatDataset()), so the script in play for demo.advance/demo.back is read
     * from the id itself. Null when the id belongs to no known script.
     *
     * @return array{id: string, title: string, steps: list<array<string, mixed>>}|null
     */
    public function scriptForObjectId(string $objectId): ?array
    {
        foreach (self::FAMILIES as $class) {
            if (str_starts_with($objectId, $class::id() . ':')) {
                return $this->describe($class);
            }
        }

        return null;
    }

    /**
     * Every known script -- used where a caller needs to see every beat's narration regardless
     * of which family it belongs to (scripts/publish-narration-audio.php), never by the
     * request-serving path above, which only ever needs the one script a given family or
     * object_id resolves to.
     *
     * @return list<array{id: string, title: string, steps: list<array<string, mixed>>}>
     */
    public function allScripts(): array
    {
        return array_map(
            fn (string $class): array => $this->describe($class),
            array_values(self::FAMILIES)
        );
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
     * @param class-string<GuidedWalkthrough>|class-string<InvestorPitch> $class
     * @return array{id: string, title: string, steps: list<array<string, mixed>>}
     */
    private function describe(string $class): array
    {
        return ['id' => $class::id(), 'title' => $class::title(), 'steps' => $class::steps()];
    }
}
