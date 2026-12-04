<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Controller\DemoController;
use App\Http\Request;
use App\Http\Response;
use App\Security\ServiceAuthenticator;
use App\Security\SignedRequestVerifier;
use App\Sequence\GuidedWalkthrough;
use App\ServiceDescriptor;
use App\Sequence\SequenceRepository;

$spatialCall = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:present',
    'content' => ['operation' => 'demo.present'],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true]]],
], 'conductor.elonn');

$nonSpatialCall = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:present-non-spatial',
    'content' => ['operation' => 'demo.present'],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => false]]],
], 'conductor.elonn');

$noRuntimeContextCall = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:present-no-runtime',
    'content' => ['operation' => 'demo.present'],
    'context' => [],
], 'conductor.elonn');

$unsupportedOperation = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:unsupported',
    'content' => ['operation' => 'demo.unknown'],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true]]],
], 'conductor.elonn');

$missingId = demo_call_payload(demo_call_controller(), [
    'id' => '',
    'content' => ['operation' => 'demo.present'],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true]]],
], 'conductor.elonn');

$missingContext = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:missing-context',
    'content' => ['operation' => 'demo.present'],
], 'conductor.elonn');

$unauthenticatedCall = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:unauthenticated',
    'content' => ['operation' => 'demo.present'],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true]]],
], 'unknown.elonn');

$unauthenticatedMetrics = demo_response_payload(demo_call_controller()->metrics(demo_metrics_request([])));
$authenticatedMetrics = demo_response_payload(demo_call_controller()->metrics(demo_metrics_request([
    'authorization' => 'Bearer test-admin-demo-token',
    'x-elonn-service' => 'admin.elonn',
])));

$application = (string) file_get_contents(__DIR__ . '/../src/Application.php');
$descriptor = ServiceDescriptor::payload();
$publication = json_decode((string) file_get_contents(__DIR__ . '/../public/demo-publication.json'), true);
$contract = json_decode((string) file_get_contents(__DIR__ . '/../public/demo.json'), true);
$presentOperation = $contract['endpoints'][0]['operations'][0] ?? [];

$presentedObject = $spatialCall['objects'][0] ?? [];
$presentedResource = $spatialCall['resources'][0] ?? [];
$presentedPlacement = $spatialCall['placements'][0] ?? [];
$expectedStepCount = count(GuidedWalkthrough::steps());
$discoverFirstBeat = demo_first_step($presentedResource, 'beat.discover_first');
$discoverFirstTrigger = $discoverFirstBeat['trigger'] ?? null;

$checks = [
    'demo.present with spatial_ui declared returns one demo.presentation Object, one presentation.sequence Resource, one carry Placement, no errors' =>
        demo_is_dataset($spatialCall)
        && ($spatialCall['errors'] ?? null) === []
        && count($spatialCall['objects'] ?? []) === 1
        && count($spatialCall['resources'] ?? []) === 1
        && count($spatialCall['placements'] ?? []) === 1
        && ($presentedObject['type'] ?? '') === 'demo.presentation'
        && ($presentedResource['type'] ?? '') === 'presentation.sequence'
        && ($presentedPlacement['type'] ?? '') === 'carry',

    'the demo.presentation Object declares all four canonical text fields independently at the top level' =>
        is_string($presentedObject['title'] ?? null) && ($presentedObject['title'] ?? '') !== ''
        && ($presentedObject['name'] ?? null) === ''
        && is_string($presentedObject['summary'] ?? null) && ($presentedObject['summary'] ?? '') !== ''
        && ($presentedObject['description'] ?? null) === '',

    'the Object references the Resource by id, resolved against the Dataset-level resources' =>
        ($presentedObject['content']['sequence_resource'] ?? '') === ($presentedResource['id'] ?? null)
        && in_array($presentedResource['id'] ?? null, array_column($presentedObject['resources'] ?? [], 'id'), true),

    'the Placement names the same Object id, per canonical/placement.md' =>
        ($presentedPlacement['content']['object'] ?? '') === ($presentedObject['id'] ?? null),

    'the presentation.sequence Resource carries required_capabilities and the full ordered step list, unaltered' =>
        ($presentedResource['content']['required_capabilities'] ?? []) === ['spatial_ui']
        && count($presentedResource['content']['steps'] ?? []) === $expectedStepCount,

    'a member_action beat carries a generic trigger, never a pre-known Object id' =>
        is_array($discoverFirstTrigger)
        && ($discoverFirstTrigger['type'] ?? '') === 'member_action'
        && ($discoverFirstTrigger['action'] ?? '') === 'finding_opened'
        && !array_key_exists('ref', $discoverFirstTrigger)
        && !array_key_exists('object_id', $discoverFirstTrigger),

    'no beat carries operation_invocation -- a beat only reacts to real state, never causes it' =>
        array_reduce(
            (array) ($presentedResource['content']['steps'] ?? []),
            static fn (bool $carry, array $step): bool => $carry && !array_key_exists('operation_invocation', $step),
            true
        ),

    'no beat hardcodes a member-specific Object id, search result or Service response' =>
        array_reduce(
            (array) ($presentedResource['content']['steps'] ?? []),
            static function (bool $carry, array $step): bool {
                $encoded = json_encode($step) ?: '';
                return $carry && !str_contains($encoded, 'REPLACE_WITH_REAL') && !str_contains($encoded, '"object_id"');
            },
            true
        ),

    'a Runtime not declaring the required capability receives demo.capability_unavailable, no content' =>
        demo_has_error($nonSpatialCall, 'demo.capability_unavailable')
        && ($nonSpatialCall['objects'] ?? []) === []
        && ($nonSpatialCall['resources'] ?? []) === []
        && ($nonSpatialCall['placements'] ?? []) === [],

    'a Call with no runtime context at all is treated as lacking the capability, not a crash' =>
        demo_has_error($noRuntimeContextCall, 'demo.capability_unavailable'),

    'Unsupported operation returns Dataset.errors' => demo_has_error($unsupportedOperation, 'demo.unsupported_operation'),
    'Missing Call.id returns Dataset.errors' => demo_has_error($missingId, 'call.id_required'),
    'Missing Call.context returns Dataset.errors' => demo_has_error($missingContext, 'call.context_required'),

    'Demo rejects unauthenticated /demo/call callers' => ($unauthenticatedCall['errors'][0]['code'] ?? '') === 'demo.service_auth_failed',
    'Demo rejects unauthenticated /metrics callers' => ($unauthenticatedMetrics['errors'][0]['code'] ?? '') === 'demo.service_auth_failed',
    'Demo /metrics returns a Service-Metrics Snapshot for admin.elonn' => ($authenticatedMetrics['contract_version'] ?? '') === '1.0'
        && ($authenticatedMetrics['service'] ?? '') === 'demo.elonn',

    'Demo Call response does not use protocol wrapper fields' => !array_key_exists('status', $spatialCall)
        && !array_key_exists('steps', $spatialCall)
        && !array_key_exists('sequence', $spatialCall),

    'Demo registers canonical call route' => str_contains($application, "'/demo/call'"),
    'Demo publishes a legacy service descriptor' => str_contains($application, "'/descriptor'")
        && ($descriptor['service'] ?? '') === 'demo'
        && isset($descriptor['operations']['demo.present']),
    'Demo publishes a canonical Service Publication' => ($publication['service']['id'] ?? '') === 'demo.elonn'
        && ($publication['service']['domain'] ?? '') === 'demonstration'
        && ($publication['contract']['json'] ?? '') === 'https://demo.elonn.com/demo.json'
        && !array_key_exists('endpoints', is_array($publication) ? $publication : [])
        && !array_key_exists('errors', is_array($publication) ? $publication : []),
    'Demo publishes a matching Service Contract' => ($contract['service']['id'] ?? '') === 'demo.elonn'
        && ($contract['contract']['revision'] ?? null) === ($publication['contract']['revision'] ?? null)
        && ($contract['endpoints'][0]['id'] ?? '') === 'demo.call'
        && ($contract['endpoints'][0]['path'] ?? '') === '/demo/call'
        && ($presentOperation['id'] ?? '') === 'demo.present'
        && ($presentOperation['model_selectable'] ?? null) === true
        && ($presentOperation['arguments'] ?? null) === []
        && in_array('conductor.elonn', $contract['endpoints'][0]['authorization'] ?? [], true),
    'demo.json declares all four canonical text fields, with type and meaning, for the Object structure it defines (Resource has no such requirement, per canonical/resource.md)' =>
        array_reduce(
            ['demo.presentation object'],
            static function (bool $carry, string $key) use ($contract): bool {
                $fields = (array) ($contract['structures']['service'][$key]['canonical_text_fields'] ?? []);
                foreach (['title', 'name', 'summary', 'description'] as $field) {
                    if (($fields[$field]['type'] ?? '') !== 'string' || trim((string) ($fields[$field]['meaning'] ?? '')) === '') {
                        return false;
                    }
                }

                return $carry;
            },
            true
        )
        && is_string($contract['structures']['service']['presentation.sequence Resource'] ?? null),
];

$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ': ' . $label . PHP_EOL;
    $failed += $passed ? 0 : 1;
}

exit($failed === 0 ? 0 : 1);

/**
 * @param array<string, mixed> $resource
 * @return array<string, mixed>
 */
function demo_first_step(array $resource, string $stepId): array
{
    foreach (($resource['content']['steps'] ?? []) as $step) {
        if (is_array($step) && ($step['id'] ?? '') === $stepId) {
            return $step;
        }
    }

    return [];
}

function demo_call_controller(): DemoController
{
    return new DemoController(
        new ServiceAuthenticator(
            ['admin.elonn' => 'test-admin-demo-token'],
            new SignedRequestVerifier('', ['test-key' => demo_test_public_key()])
        ),
        new SequenceRepository()
    );
}

/**
 * @param array<string, string> $headers
 */
function demo_metrics_request(array $headers): Request
{
    $reflection = new ReflectionClass(Request::class);
    $constructor = $reflection->getConstructor();
    assert($constructor instanceof ReflectionMethod);
    $constructor->setAccessible(true);
    $request = $reflection->newInstanceWithoutConstructor();
    $constructor->invoke($request, 'GET', '/metrics', $headers, [], '', []);

    return $request;
}

/**
 * @param array<string, mixed> $body
 * @return array<string, mixed>
 */
function demo_call_payload(DemoController $controller, array $body, string $service): array
{
    return demo_response_payload($controller->call(demo_request($body, $service)));
}

/**
 * @param array<string, mixed> $body
 */
function demo_request(array $body, string $service): Request
{
    $reflection = new ReflectionClass(Request::class);
    $constructor = $reflection->getConstructor();
    assert($constructor instanceof ReflectionMethod);
    $constructor->setAccessible(true);
    $request = $reflection->newInstanceWithoutConstructor();
    $encoded = json_encode($body) ?: '{}';
    $headers = ['x-elonn-service' => $service, 'x-elonn-member-id' => '99'];
    if ($service === 'conductor.elonn') {
        $headers += demo_signed_headers('POST', '/demo/call', $encoded);
    }
    $constructor->invoke($request, 'POST', '/demo/call', $headers, [], $encoded, $body);

    return $request;
}

/**
 * @return array<string, string>
 */
function demo_signed_headers(string $method, string $path, string $body): array
{
    $timestamp = (string) time();
    $digest = base64_encode(hash('sha256', $body, true));
    $canonical = implode("\n", [strtoupper($method), $path, $timestamp, $digest]);
    $signature = '';
    if (!openssl_sign($canonical, $signature, demo_test_private_key(), OPENSSL_ALGO_SHA256)) {
        throw new RuntimeException('Unable to sign Demo test request.');
    }

    return [
        'x-elonn-key-id' => 'test-key',
        'x-elonn-timestamp' => $timestamp,
        'x-elonn-body-sha256' => $digest,
        'x-elonn-signature' => base64_encode($signature),
    ];
}

function demo_test_private_key(): string
{
    static $privateKeyPem = null;
    if ($privateKeyPem === null) {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        if ($key === false || !openssl_pkey_export($key, $privateKeyPem)) {
            throw new RuntimeException('Unable to generate Demo test signing key.');
        }
    }

    return $privateKeyPem;
}

function demo_test_public_key(): string
{
    $key = openssl_pkey_get_private(demo_test_private_key());
    $details = $key === false ? false : openssl_pkey_get_details($key);

    return is_array($details) ? (string) ($details['key'] ?? '') : '';
}

/**
 * @return array<string, mixed>
 */
function demo_response_payload(Response $response): array
{
    $property = new ReflectionProperty(Response::class, 'body');
    $property->setAccessible(true);
    $payload = json_decode((string) $property->getValue($response), true);

    return is_array($payload) ? $payload : [];
}

/**
 * @param array<string, mixed> $payload
 */
function demo_is_dataset(array $payload): bool
{
    foreach (['id', 'type', 'scope', 'mode', 'created', 'objects', 'actions', 'relationships', 'collections', 'resources', 'placements', 'errors', 'context'] as $key) {
        if (!array_key_exists($key, $payload)) {
            return false;
        }
    }

    return ($payload['type'] ?? '') === 'service';
}

/**
 * @param array<string, mixed> $payload
 */
function demo_has_error(array $payload, string $code): bool
{
    if (!demo_is_dataset($payload)) {
        return false;
    }
    foreach (($payload['errors'] ?? []) as $error) {
        if (is_array($error) && ($error['code'] ?? '') === $code && is_string($error['class'] ?? null)) {
            return true;
        }
    }

    return false;
}
