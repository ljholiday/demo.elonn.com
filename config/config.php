<?php

declare(strict_types=1);

$environment = demo_string_config('APP_ENV', 'local');

return [
    'app' => [
        'environment' => $environment,
        'debug' => demo_bool_config('APP_DEBUG', false),
        'url' => demo_service_url('APP_URL', $environment, 'https://demo.elonn.local', 'https://demo.elonn.com'),
        'title' => 'Demo',
    ],
    'service_auth' => [
        'conductor_keys_url' => rtrim(
            demo_string_config(
                'CONDUCTOR_SERVICE_KEYS_URL',
                demo_peer_url('conductor', $environment) . '/.well-known/elonn-service-keys.json'
            ),
            '/'
        ),
        'admin' => [
            'token' => demo_string_config('ELONN_ADMIN_DEMO_TOKEN'),
        ],
    ],
    'services' => [
        'api_base_url' => rtrim(demo_string_config('ELONN_API_BASE_URL', demo_peer_url('api', $environment)), '/'),
        'social_base_url' => rtrim(demo_string_config('ELONN_SOCIAL_BASE_URL', demo_peer_url('social', $environment)), '/'),
        'docs_base_url' => rtrim(demo_string_config('ELONN_DOCS_BASE_URL', demo_peer_url('docs', $environment)), '/'),
        // elonn.local/elonn.com itself -- the bare apex domain, not a `<name>.elonn.*`
        // peer (demo_peer_url() always inserts its own `.elonn.` segment, which would
        // build the non-existent host elonn.elonn.local/elonn.elonn.com here), so this
        // follows the same environment-branch 'app.url' above already uses instead.
        // design-token assets (public/design/assets/...) live there, already served
        // directly with no auth gate -- unlike Storage, nothing needs fetching/
        // re-embedding server-side.
        'elonn_base_url' => demo_service_url('ELONN_SITE_BASE_URL', $environment, 'https://elonn.local', 'https://elonn.com'),
    ],
    'storage_service' => [
        'base_url' => demo_peer_url('storage', $environment),
        'resource_url' => rtrim(demo_string_config('ELONN_STORAGE_RESOURCE_URL', demo_peer_url('storage', $environment) . '/resources'), '/'),
        'timeout_seconds' => 8,
        'service_name' => demo_string_config('ELONN_STORAGE_SERVICE_CALLER', 'demo.elonn'),
        'token' => demo_string_config('ELONN_DEMO_STORAGE_TOKEN'),
    ],
    'narration' => [
        // Relative to this Service's own base path (App\Application's own $basePath, or
        // BASE_PATH in a standalone script) -- never resolved here, so this file stays safe
        // to require standalone without a BASE_PATH constant defined (tests/config-test.php).
        // audio_dir is where scripts/publish-narration-audio.php generates WAVs locally
        // (Kokoro only runs on the machine that has it installed -- never a target
        // environment's own concern). ledger_path is this Service's own record of which
        // beats it has published, read/written only through its own HTTP boundary
        // (DemoController::narrationLedger()/publishNarration()) -- never a file another
        // environment reads or writes directly; see storage/.gitignore.
        'audio_dir' => 'storage/narration-audio',
        'ledger_path' => 'storage/narration-audio-ledger.json',
        // Overridable for a machine where narration-studio lives somewhere else.
        'narrate_bin' => demo_string_config('NARRATION_STUDIO_BIN', '/home/ljholiday/Repositories/narration-studio/bin/narrate'),
        'voice' => demo_string_config('NARRATION_VOICE', 'af_heart'),
    ],
];

function demo_string_config(string $key, string $default = ''): string
{
    $value = $_SERVER[$key] ?? $_ENV[$key] ?? $default;
    return trim((string) $value);
}

function demo_bool_config(string $key, bool $default): bool
{
    $value = $_SERVER[$key] ?? $_ENV[$key] ?? $default;
    if (is_bool($value)) {
        return $value;
    }

    return filter_var($value, FILTER_VALIDATE_BOOL);
}

function demo_service_url(string $key, string $environment, string $localDefault, string $productionDefault): string
{
    $default = in_array(strtolower($environment), ['local', 'development', 'dev', 'testing'], true)
        ? $localDefault
        : $productionDefault;

    return rtrim(demo_string_config($key, $default), '/');
}

/**
 * Every Service on this platform follows one naming rule: <name>.elonn.local or <name>.elonn.com.
 * A compliant peer's address is therefore always derivable from this Service's own environment
 * classification -- never a separately hand-typed URL literal to keep in sync per Service.
 */
function demo_peer_url(string $peerName, string $environment): string
{
    $local = in_array(strtolower($environment), ['local', 'development', 'dev', 'testing'], true);

    return 'https://' . $peerName . '.elonn.' . ($local ? 'local' : 'com');
}
