<?php

declare(strict_types=1);

namespace App\Environment;

/**
 * Idempotently ensures the persistent demo population (DemoEnvironmentBlueprint) exists via
 * DemoEnvironmentProvisioner, and records the outcome. Deliberately NOT a reset: "Do not build
 * a destructive teardown mechanism at this stage. The demonstration environment should be
 * persistent... accumulate history and develop into a believable social world" (explicit
 * instruction). Safe to run repeatedly -- each run only adds whatever the blueprint still
 * lacks; nothing already present is torn down or recreated.
 *
 * This explicitly does NOT manage two other, differently-scoped lifecycles (same instruction):
 * - Changes the demo member makes during an individual live demonstration (searches, panels
 *   opened, a real RSVP) are the demo member's own ordinary account history, exactly like any
 *   other member's -- never touched here.
 * - The beat sequence's own presentation/progression state (which beat is current, timers,
 *   narration) is held entirely in the Runtime's own GuideController, in memory, for the
 *   current session only -- demo.elonn.local never persists it, so there is nothing here to
 *   manage for it either.
 *
 * api.elonn.local, social.elonn.local and docs.elonn.local's own member-facing deletion/
 * withdrawal/removal coverage is uneven (docs.elonn.local has a real per-document delete;
 * social.elonn.local has none at all for a community, event, conversation or membership,
 * though an event RSVP can be changed to "declined"; api.elonn.local has no account
 * deactivation at all) -- recorded as a platform deficiency (agents.elonn.com), not
 * worked around here with a direct database delete.
 */
final class DemoEnvironmentSync
{
    public function __construct(
        private readonly DemoEnvironmentProvisioner $provisioner,
        private readonly string $statusFile,
    ) {
    }

    /** @return array<string, mixed> */
    public function status(): array
    {
        if (!is_file($this->statusFile)) {
            return ['provisioned' => false, 'last_run' => null];
        }

        $decoded = json_decode((string) file_get_contents($this->statusFile), true);
        return is_array($decoded) ? $decoded : ['provisioned' => false, 'last_run' => null];
    }

    /** @return array<string, mixed> */
    public function run(): array
    {
        $result = $this->provisioner->provision();
        $record = [
            'provisioned' => true,
            'last_run' => gmdate('c'),
            'result' => $result,
        ];

        $directory = dirname($this->statusFile);
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
        file_put_contents($this->statusFile, json_encode($record, JSON_PRETTY_PRINT));

        return $record;
    }
}
