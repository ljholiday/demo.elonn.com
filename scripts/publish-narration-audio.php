<?php

declare(strict_types=1);

/**
 * Generates and publishes narration audio for every beat's own narration text (dev.elonn
 * canonical/audio.md), across every known script and Runtime variant (SequenceRepository::
 * allScripts()). Narration text in GuidedWalkthrough.php/InvestorPitch.php and their Web
 * counterparts stays the authoritative source -- this script only derives audio from it and
 * never writes back to those files.
 *
 * 1. Builds a narration-studio script file (narration-studio's own JSON format, not an
 *    Elonn-specific one) naming one segment per beat, id = beat's own full Object id
 *    (`{script_id}:{beat_id}`, already globally unique -- DemoController::beatDataset()).
 * 2. Shells out to narration-studio's `bin/narrate script` (config narration.narrate_bin) to
 *    generate or skip-unchanged each segment's WAV into config narration.audio_dir --
 *    narration-studio's own incremental-generation logic decides what actually gets
 *    (re)synthesized; this script never duplicates that decision.
 * 3. For each beat whose resulting WAV's content differs from what the ledger
 *    (narration.ledger_path) last published for it, uploads the bytes to Storage
 *    (StorageClient::create()) and records the new Resource id. A beat already current in
 *    the ledger is left alone -- no redundant Storage write, no new Resource identity for
 *    unchanged content (`resource.md`, Characteristics).
 *
 * Usage: php scripts/publish-narration-audio.php
 * Exit codes: 0 all current or published; 1 one or more beats failed to generate or publish.
 */

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/vendor/autoload.php';

use App\Narration\NarrationAudioLedger;
use App\Security\ServiceIdentity;
use App\Sequence\SequenceRepository;
use App\Storage\StorageClient;
use App\Storage\StorageClientException;
use App\Support\Environment;

Environment::load(BASE_PATH);
$config = require BASE_PATH . '/config/config.php';

$narrationConfig = (array) ($config['narration'] ?? []);
$audioDir = BASE_PATH . '/' . (string) ($narrationConfig['audio_dir'] ?? '');
$ledgerPath = BASE_PATH . '/' . (string) ($narrationConfig['ledger_path'] ?? '');
$narrateBin = (string) ($narrationConfig['narrate_bin'] ?? '');
$voice = (string) ($narrationConfig['voice'] ?? 'af_heart');

if ($audioDir === '' || $ledgerPath === '' || $narrateBin === '') {
    fwrite(STDERR, "error: narration config (audio_dir/ledger_path/narrate_bin) is incomplete.\n");
    exit(1);
}

if (!is_executable($narrateBin)) {
    fwrite(STDERR, "error: narration.narrate_bin '$narrateBin' is not an executable file.\n");
    exit(1);
}

$storageConfig = (array) ($config['storage_service'] ?? []);
$storage = new StorageClient(
    (string) ($storageConfig['resource_url'] ?? ''),
    new ServiceIdentity(
        (string) ($storageConfig['service_name'] ?? 'demo.elonn'),
        (string) ($storageConfig['token'] ?? '')
    ),
    (int) ($storageConfig['timeout_seconds'] ?? 8)
);

/** @return array<string, string> language -> narration-studio language code */
function kokoroLanguageCode(string $canonicalLanguage): string
{
    return match (strtolower($canonicalLanguage)) {
        'en-gb' => 'b',
        default => 'a',
    };
}

$repository = new SequenceRepository();
$segments = [];
foreach ($repository->allScripts() as $script) {
    foreach ($script['steps'] as $step) {
        $text = trim((string) ($step['narration']['text'] ?? ''));
        if ($text === '') {
            continue;
        }
        $language = (string) ($step['narration']['language'] ?? 'en-US');
        $beatId = $script['id'] . ':' . (string) $step['id'];
        $segments[] = [
            'id' => $beatId,
            'text' => $text,
            'voice' => $voice,
            'language' => kokoroLanguageCode($language),
        ];
    }
}

if ($segments === []) {
    echo "No beats carry narration text; nothing to publish.\n";
    exit(0);
}

$scriptFile = tempnam(sys_get_temp_dir(), 'demo-narration-') . '.json';
file_put_contents($scriptFile, json_encode([
    'defaults' => ['voice' => $voice, 'speed' => 1.0, 'format' => 'wav'],
    'segments' => $segments,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

if (!is_dir($audioDir) && !mkdir($audioDir, 0775, true) && !is_dir($audioDir)) {
    fwrite(STDERR, "error: could not create audio directory '$audioDir'.\n");
    exit(1);
}

$command = sprintf(
    '%s script %s --out-dir %s 2>&1',
    escapeshellarg($narrateBin),
    escapeshellarg($scriptFile),
    escapeshellarg($audioDir)
);
echo "Running narration-studio...\n";
passthru($command, $narrateExit);
unlink($scriptFile);

if ($narrateExit !== 0 && $narrateExit !== 3) {
    fwrite(STDERR, "error: narration-studio exited with code $narrateExit.\n");
    exit(1);
}
if ($narrateExit === 3) {
    fwrite(STDERR, "warning: narration-studio reported one or more segment failures; publishing what did generate.\n");
}

$ledger = NarrationAudioLedger::fromFile($ledgerPath);
$published = 0;
$unchanged = 0;
$failed = [];

foreach ($segments as $segment) {
    $beatId = $segment['id'];
    $wavPath = $audioDir . '/' . $beatId . '.wav';
    if (!is_file($wavPath)) {
        // narration-studio reported this segment as failed above; already surfaced there.
        $failed[] = $beatId;
        continue;
    }

    $fingerprint = NarrationAudioLedger::fingerprint(
        $segment['text'],
        $segment['voice'],
        $segment['language'],
        1.0
    );

    if ($ledger->isCurrent($beatId, $fingerprint)) {
        $unchanged++;
        continue;
    }

    $bytes = file_get_contents($wavPath);
    if ($bytes === false) {
        fwrite(STDERR, "error: could not read generated audio for '$beatId'.\n");
        $failed[] = $beatId;
        continue;
    }

    try {
        $resource = $storage->create('audio/wav', $bytes);
    } catch (StorageClientException $exception) {
        fwrite(STDERR, "error: publishing '$beatId' failed: {$exception->getMessage()}\n");
        $failed[] = $beatId;
        continue;
    }

    $ledger->record($beatId, (string) $resource['id'], $fingerprint, $wavPath);
    echo "published: $beatId -> {$resource['id']}\n";
    $published++;
}

$ledger->save($ledgerPath);

echo "\nPublished: $published  Unchanged: $unchanged  Failed: " . count($failed) . "\n";
if ($failed !== []) {
    fwrite(STDERR, 'Failed beats: ' . implode(', ', $failed) . "\n");
    exit(1);
}

exit(0);
