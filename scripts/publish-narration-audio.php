<?php

declare(strict_types=1);

/**
 * Generates narration audio locally, then publishes approved audio to a chosen target
 * environment's own Demo and Storage Services, entirely over authenticated HTTP (dev.elonn
 * canonical/audio.md). Narration text in GuidedWalkthrough.php/InvestorPitch.php and their
 * Web counterparts stays the authoritative source -- this script only derives audio from it
 * and never writes back to those files.
 *
 * Generation (Kokoro, via narration-studio) only ever runs on the machine that has it
 * installed -- never something a target environment does for itself. Publishing is a
 * separate step from generation: it never requires deploying code or filesystem access to
 * the target, only the same authenticated Service-to-Service HTTP every other cross-Service
 * call on this platform already uses.
 *
 * 1. Builds a narration-studio script file (narration-studio's own JSON format, not an
 *    Elonn-specific one) naming one segment per beat, id = beat's own full Object id
 *    (`{script_id}:{beat_id}`, already globally unique -- DemoController::beatDataset()).
 * 2. Shells out to narration-studio's `bin/narrate script` (config narration.narrate_bin) to
 *    generate or skip-unchanged each segment's WAV into config narration.audio_dir --
 *    narration-studio's own incremental-generation logic decides what actually gets
 *    (re)synthesized; this script never duplicates that decision.
 * 3. Fetches the publish target's own current narration ledger (GET /demo/narration/ledger,
 *    admin.elonn-authenticated) to learn which beats it already has current. For each beat
 *    whose generated WAV content differs from that, uploads the bytes to the target's own
 *    Storage (StorageClient::create()) and tells the target Demo instance to associate the
 *    beat with the new Resource (POST /demo/narration/publish) -- the target records that
 *    itself, on its own disk, from inside its own process. A beat already current there is
 *    left alone -- no redundant Storage write, no new Resource identity for unchanged
 *    content (`resource.md`, Characteristics).
 *
 * Usage: php scripts/publish-narration-audio.php [--target=local|production]
 *   --target=local (default): publishes to this installation's own Demo/Storage.
 *   --target=production: publishes to the real demo.elonn.com/storage.elonn.com, using
 *     NARRATION_PUBLISH_DEMO_TOKEN_PRODUCTION and NARRATION_PUBLISH_STORAGE_TOKEN_PRODUCTION
 *     from this installation's own .env (set those two once; never committed to git).
 *
 * To publish somewhere neither name covers, or to override a --target=production default,
 * set the underlying URL/token env vars directly (these always win over --target's own
 * defaults, and never come from this installation's own config, which always describes
 * itself):
 *   NARRATION_PUBLISH_DEMO_URL=https://demo.elonn.com \
 *   NARRATION_PUBLISH_DEMO_TOKEN=<that target's own ELONN_ADMIN_DEMO_TOKEN> \
 *   NARRATION_PUBLISH_STORAGE_RESOURCE_URL=https://storage.elonn.com/resources \
 *   NARRATION_PUBLISH_STORAGE_TOKEN=<that target's own ELONN_DEMO_STORAGE_TOKEN> \
 *   php scripts/publish-narration-audio.php
 *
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
$narrateBin = (string) ($narrationConfig['narrate_bin'] ?? '');
$voice = (string) ($narrationConfig['voice'] ?? 'af_heart');

if ($audioDir === '' || $narrateBin === '') {
    fwrite(STDERR, "error: narration config (audio_dir/narrate_bin) is incomplete.\n");
    exit(1);
}

if (!is_executable($narrateBin)) {
    fwrite(STDERR, "error: narration.narrate_bin '$narrateBin' is not an executable file.\n");
    exit(1);
}

$storageConfig = (array) ($config['storage_service'] ?? []);
$serviceAuthConfig = (array) ($config['service_auth'] ?? []);

function demo_publish_env(string $key, string $default = ''): string
{
    $value = $_SERVER[$key] ?? $_ENV[$key] ?? $default;
    return trim((string) $value);
}

$target = 'local';
foreach ($argv as $argument) {
    if (str_starts_with($argument, '--target=')) {
        $target = substr($argument, strlen('--target='));
    }
}
if (!in_array($target, ['local', 'production'], true)) {
    fwrite(STDERR, "error: --target must be 'local' or 'production' (got '$target').\n");
    exit(1);
}

// --target's own defaults -- the known-URL, known-env-var-name convenience for the two real
// places this ever gets published. The NARRATION_PUBLISH_* env vars below always override
// these, for a target neither name covers (or to override one of these defaults directly).
[$defaultDemoUrl, $defaultDemoToken, $defaultStorageUrl, $defaultStorageToken] = $target === 'production'
    ? [
        rtrim(demo_peer_url('demo', 'production'), '/'),
        demo_publish_env('NARRATION_PUBLISH_DEMO_TOKEN_PRODUCTION'),
        rtrim(demo_peer_url('storage', 'production'), '/') . '/resources',
        demo_publish_env('NARRATION_PUBLISH_STORAGE_TOKEN_PRODUCTION'),
    ]
    : [
        (string) ($config['app']['url'] ?? ''),
        (string) ($serviceAuthConfig['admin']['token'] ?? ''),
        (string) ($storageConfig['resource_url'] ?? ''),
        (string) ($storageConfig['token'] ?? ''),
    ];

$targetDemoUrl = rtrim(demo_publish_env('NARRATION_PUBLISH_DEMO_URL', $defaultDemoUrl), '/');
$targetDemoToken = demo_publish_env('NARRATION_PUBLISH_DEMO_TOKEN', $defaultDemoToken);
$targetStorageResourceUrl = rtrim(demo_publish_env('NARRATION_PUBLISH_STORAGE_RESOURCE_URL', $defaultStorageUrl), '/');
$targetStorageToken = demo_publish_env('NARRATION_PUBLISH_STORAGE_TOKEN', $defaultStorageToken);

if ($targetDemoUrl === '' || $targetDemoToken === '' || $targetStorageResourceUrl === '' || $targetStorageToken === '') {
    fwrite(STDERR, "error: publish target is not fully configured (Demo URL/token, Storage URL/token).\n");
    exit(1);
}

$storage = new StorageClient(
    $targetStorageResourceUrl,
    new ServiceIdentity(
        (string) ($storageConfig['service_name'] ?? 'demo.elonn'),
        $targetStorageToken
    ),
    (int) ($storageConfig['timeout_seconds'] ?? 8)
);

$demoIdentity = new ServiceIdentity('admin.elonn', $targetDemoToken);

/**
 * @param array<int, string> $headers
 * @return array{status: int, body: string}
 */
function demo_publish_http(string $method, string $url, array $headers, string $body = ''): array
{
    $context = stream_context_create([
        'http' => [
            'method' => $method,
            'header' => implode("\r\n", $headers),
            'content' => $body,
            'timeout' => 10,
            'ignore_errors' => true,
        ],
    ]);

    $responseBody = @file_get_contents($url, false, $context);
    $status = 0;
    foreach ($http_response_header ?? [] as $header) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $header, $matches) === 1) {
            $status = (int) $matches[1];
        }
    }

    return ['status' => $status, 'body' => $responseBody === false ? '' : $responseBody];
}

echo "Publish target: $targetDemoUrl\n";
$ledgerResponse = demo_publish_http(
    'GET',
    $targetDemoUrl . '/demo/narration/ledger',
    array_merge($demoIdentity->headers(), ['Accept: application/json'])
);
if ($ledgerResponse['status'] !== 200) {
    fwrite(STDERR, "error: could not read the target's current narration ledger (status {$ledgerResponse['status']}): {$ledgerResponse['body']}\n");
    exit(1);
}
$ledgerDecoded = json_decode($ledgerResponse['body'], true);
$ledger = NarrationAudioLedger::fromEntries(is_array($ledgerDecoded['beats'] ?? null) ? $ledgerDecoded['beats'] : []);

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

    $publishResponse = demo_publish_http(
        'POST',
        $targetDemoUrl . '/demo/narration/publish',
        array_merge($demoIdentity->headers(), ['Content-Type: application/json']),
        (string) json_encode([
            'beat_id' => $beatId,
            'resource_id' => (string) $resource['id'],
            'fingerprint' => $fingerprint,
        ])
    );
    if ($publishResponse['status'] !== 200) {
        fwrite(STDERR, "error: $targetDemoUrl rejected publishing '$beatId' (status {$publishResponse['status']}): {$publishResponse['body']}\n");
        $failed[] = $beatId;
        continue;
    }

    echo "published: $beatId -> {$resource['id']}\n";
    $published++;
}

echo "\nPublished: $published  Unchanged: $unchanged  Failed: " . count($failed) . "\n";
if ($failed !== []) {
    fwrite(STDERR, 'Failed beats: ' . implode(', ', $failed) . "\n");
    exit(1);
}

exit(0);
