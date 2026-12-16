<?php

declare(strict_types=1);

namespace App\Narration;

/**
 * Tracks which beat (its full id, e.g. `demo.presentation:guided_walkthrough:beat.welcome_narrate`)
 * currently has published narration audio, and whether that audio is still current for the
 * beat's present narration text/voice/language/speed (dev.elonn canonical/audio.md).
 *
 * This is derived, environment-specific state (a Storage Resource id is only meaningful
 * against the Storage instance it was published to) -- never committed to version control
 * (see storage/.gitignore), and never the source of narration text itself, which stays
 * authoritative in GuidedWalkthrough.php/InvestorPitch.php and their Web counterparts.
 */
final class NarrationAudioLedger
{
    /** @var array<string, array{resource_id: string, fingerprint: string, file: string}> */
    private array $entries;

    /** @param array<string, array{resource_id: string, fingerprint: string, file: string}> $entries */
    private function __construct(array $entries)
    {
        $this->entries = $entries;
    }

    public static function fromFile(string $path): self
    {
        if (!is_file($path)) {
            return new self([]);
        }

        $raw = json_decode((string) file_get_contents($path), true);
        $entries = is_array($raw) && is_array($raw['beats'] ?? null) ? $raw['beats'] : [];

        $valid = [];
        foreach ($entries as $beatId => $entry) {
            if (!is_string($beatId) || !is_array($entry)) {
                continue;
            }
            $resourceId = (string) ($entry['resource_id'] ?? '');
            $fingerprint = (string) ($entry['fingerprint'] ?? '');
            $file = (string) ($entry['file'] ?? '');
            if ($resourceId === '' || $fingerprint === '' || $file === '') {
                continue;
            }
            $valid[$beatId] = ['resource_id' => $resourceId, 'fingerprint' => $fingerprint, 'file' => $file];
        }

        return new self($valid);
    }

    /** @param array<string, array{resource_id: string, fingerprint: string, file: string}> $entries */
    public static function fromEntries(array $entries): self
    {
        return new self($entries);
    }

    /** @return array{resource_id: string, fingerprint: string, file: string}|null */
    public function get(string $beatId): ?array
    {
        return $this->entries[$beatId] ?? null;
    }

    public function isCurrent(string $beatId, string $expectedFingerprint): bool
    {
        $entry = $this->entries[$beatId] ?? null;
        return $entry !== null && $entry['fingerprint'] === $expectedFingerprint;
    }

    public function record(string $beatId, string $resourceId, string $fingerprint, string $file): void
    {
        $this->entries[$beatId] = ['resource_id' => $resourceId, 'fingerprint' => $fingerprint, 'file' => $file];
    }

    public function save(string $path): void
    {
        $payload = json_encode(['beats' => $this->entries], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $tmpPath = $path . '.tmp';
        file_put_contents($tmpPath, $payload . "\n");
        rename($tmpPath, $path);
    }

    public static function fingerprint(string $text, string $voice, string $language, float $speed): string
    {
        return hash('sha256', $text . "\x1f" . $voice . "\x1f" . $language . "\x1f" . sprintf('%.6f', $speed));
    }
}
