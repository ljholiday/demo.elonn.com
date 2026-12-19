<?php

declare(strict_types=1);

namespace App\Narration;

/**
 * Tracks which beat (its full id, e.g. `demo.presentation:guided_walkthrough:beat.welcome_narrate`)
 * currently has published narration audio, and whether that audio is still current for the
 * beat's present narration text/voice/language/speed (dev.elonn canonical/audio.md).
 *
 * A Resource id is assigned by the Storage instance that creates it and is independent of
 * the audio bytes. This ledger records which beats THIS environment's own
 * Storage instance has actually had audio published to; this ledger is this Service's own
 * record of that, read and written only through this Service's own HTTP boundary (see
 * DemoController::publishNarration() and the GET /demo/narration/ledger route) -- never a
 * file copied or deployed onto another environment's disk, and never the source of narration
 * text itself, which stays authoritative in GuidedWalkthrough.php/InvestorPitch.php and their
 * Web counterparts.
 */
final class NarrationAudioLedger
{
    /** @var array<string, array{resource_id: string, fingerprint: string}> */
    private array $entries;

    private array $previous = [];

    private ?string $path = null;

    /** @param array<string, array{resource_id: string, fingerprint: string}> $entries */
    private function __construct(array $entries)
    {
        $this->entries = $entries;
    }

    public static function fromFile(string $path): self
    {
        if (!is_file($path)) {
            $ledger = new self([]);
            $ledger->path = $path;
            return $ledger;
        }

        $raw = json_decode((string) file_get_contents($path), true);
        $entries = is_array($raw) && is_array($raw['beats'] ?? null) ? $raw['beats'] : [];

        $ledger = new self(self::validEntries($entries));
        $ledger->previous = is_array($raw['previous'] ?? null) ? $raw['previous'] : [];
        $ledger->path = $path;
        return $ledger;
    }

    /** @param array<string, mixed> $entries */
    public static function fromEntries(array $entries): self
    {
        return new self(self::validEntries($entries));
    }

    /** @param array<string, mixed> $entries
     * @return array<string, array{resource_id: string, fingerprint: string}> */
    private static function validEntries(array $entries): array
    {
        $valid = [];
        foreach ($entries as $beatId => $entry) {
            if (!is_string($beatId) || !is_array($entry)) {
                continue;
            }
            $resourceId = (string) ($entry['resource_id'] ?? '');
            $fingerprint = (string) ($entry['fingerprint'] ?? '');
            if ($resourceId === '' || $fingerprint === '') {
                continue;
            }
            $valid[$beatId] = ['resource_id' => $resourceId, 'fingerprint' => $fingerprint];
        }

        return $valid;
    }

    /** @return array{resource_id: string, fingerprint: string}|null */
    public function get(string $beatId): ?array
    {
        return $this->entries[$beatId] ?? null;
    }

    /** @return array<string, array{resource_id: string, fingerprint: string}> */
    public function toArray(): array
    {
        return $this->entries;
    }

    public function isCurrent(string $beatId, string $expectedFingerprint): bool
    {
        $entry = $this->entries[$beatId] ?? null;
        return $entry !== null && $entry['fingerprint'] === $expectedFingerprint;
    }

    public function authorizes(string $beatId, string $resourceId): bool
    {
        return ($this->entries[$beatId]['resource_id'] ?? null) === $resourceId
            || ($this->previous[$beatId][$resourceId] ?? false) === true;
    }

    public function record(string $beatId, string $resourceId, string $fingerprint): void
    {
        $old = $this->entries[$beatId]['resource_id'] ?? null;
        if ($old !== null && $old !== $resourceId) {
            $this->previous[$beatId][$old] = true;
        }
        $this->entries[$beatId] = ['resource_id' => $resourceId, 'fingerprint' => $fingerprint];
    }

    /**
     * Persists to the path this instance was loaded from (fromFile()). Never call this on an
     * instance built via fromEntries() -- it has no file of its own to write back to.
     */
    public function save(): void
    {
        if ($this->path === null) {
            throw new \LogicException('This ledger was not loaded from a file and has no path to save to.');
        }

        $directory = dirname($this->path);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException("Could not create '$directory' to save the narration ledger.");
        }

        $payload = json_encode(['beats' => $this->entries, 'previous' => $this->previous], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $tmpPath = $this->path . '.tmp';
        if (file_put_contents($tmpPath, $payload . "\n") === false) {
            throw new \RuntimeException("Could not write '$tmpPath' -- check this process can write to its directory.");
        }
        if (!rename($tmpPath, $this->path)) {
            throw new \RuntimeException("Could not save '{$this->path}' -- check this process can write to its directory.");
        }
    }

    public static function fingerprint(string $text, string $voice, string $language, float $speed): string
    {
        return hash('sha256', $text . "\x1f" . $voice . "\x1f" . $language . "\x1f" . sprintf('%.6f', $speed));
    }
}
