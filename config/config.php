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
