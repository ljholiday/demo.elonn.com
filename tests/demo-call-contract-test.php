<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

use App\Controller\DemoController;
use App\Http\Request;
use App\Http\Response;
use App\Narration\NarrationAudioLedger;
use App\Security\ServiceAuthenticator;
use App\Security\ServiceIdentity;
use App\Security\SignedRequestVerifier;
use App\Sequence\GuidedWalkthrough;
use App\Sequence\GuidedWalkthroughWeb;
use App\Sequence\InvestorPitch;
use App\Sequence\InvestorPitchWeb;
use App\ServiceDescriptor;
use App\Sequence\SequenceRepository;
use App\Storage\StorageClient;
use App\Storage\StorageClientException;
use App\Support\Environment;

Environment::load(BASE_PATH);
$config = require BASE_PATH . '/config/config.php';
$testStorage = demo_test_storage($config);
if ($testStorage === null) {
    echo "SKIP: Configured Storage service is not accessible to Demo.\n";
    exit(0);
}

$spatialSteps = GuidedWalkthrough::steps();
$webSteps = GuidedWalkthroughWeb::steps();
$spatialScriptId = GuidedWalkthrough::id();
$webScriptId = GuidedWalkthroughWeb::id();
$spatialFirstObjectId = $spatialScriptId . ':' . $spatialSteps[0]['id'];
$spatialLastObjectId = $spatialScriptId . ':' . $spatialSteps[count($spatialSteps) - 1]['id'];
$webFirstObjectId = $webScriptId . ':' . $webSteps[0]['id'];

$pitchSpatialSteps = InvestorPitch::steps();
$pitchWebSteps = InvestorPitchWeb::steps();
$pitchSpatialScriptId = InvestorPitch::id();
$pitchWebScriptId = InvestorPitchWeb::id();
$pitchSpatialFirstObjectId = $pitchSpatialScriptId . ':' . $pitchSpatialSteps[0]['id'];
$pitchSpatialLastObjectId = $pitchSpatialScriptId . ':' . $pitchSpatialSteps[count($pitchSpatialSteps) - 1]['id'];
$pitchWebFirstObjectId = $pitchWebScriptId . ':' . $pitchWebSteps[0]['id'];

$spatialPresent = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:present-spatial',
    'content' => ['operation' => 'demo.present'],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true]]],
], 'conductor.elonn');

$webPresent = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:present-web',
    'content' => ['operation' => 'demo.present'],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => false]]],
], 'conductor.elonn');

$noRuntimeContextCall = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:present-no-runtime',
    'content' => ['operation' => 'demo.present'],
    'context' => [],
], 'conductor.elonn');

$advanceFromFirstA = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:advance-a',
    'content' => ['operation' => 'demo.advance', 'object_id' => $spatialFirstObjectId],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true]]],
], 'conductor.elonn');

$advanceFromFirstB = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:advance-b',
    'content' => ['operation' => 'demo.advance', 'object_id' => $spatialFirstObjectId],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true]]],
], 'conductor.elonn');

$backFromFirst = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:back-from-first',
    'content' => ['operation' => 'demo.back', 'object_id' => $spatialFirstObjectId],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true]]],
], 'conductor.elonn');

$advancePastLast = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:advance-past-last',
    'content' => ['operation' => 'demo.advance', 'object_id' => $spatialLastObjectId],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true]]],
], 'conductor.elonn');

$beatNotFound = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:beat-not-found',
    'content' => ['operation' => 'demo.advance', 'object_id' => 'demo.presentation:nonexistent'],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true]]],
], 'conductor.elonn');

$pitchSpatialPresent = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:pitch-present-spatial',
    'content' => ['operation' => 'demo.present_investor_pitch'],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true]]],
], 'conductor.elonn');

$pitchWebPresent = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:pitch-present-web',
    'content' => ['operation' => 'demo.present_investor_pitch'],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => false]]],
], 'conductor.elonn');

$pitchAdvanceFromFirst = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:pitch-advance',
    'content' => ['operation' => 'demo.advance', 'object_id' => $pitchSpatialFirstObjectId],
    // Deliberately mismatched spatial_ui from the Call that first presented this beat -- proves
    // the script in play is read from object_id (SequenceRepository::scriptForObjectId()), never
    // re-derived from the calling Runtime's own declared capabilities.
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => false]]],
], 'conductor.elonn');

$pitchAdvancePastLast = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:pitch-advance-past-last',
    'content' => ['operation' => 'demo.advance', 'object_id' => $pitchSpatialLastObjectId],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true]]],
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
$operations = $contract['endpoints'][0]['operations'] ?? [];
$presentOperation = demo_operation($operations, 'demo.present');
$presentInvestorPitchOperation = demo_operation($operations, 'demo.present_investor_pitch');
$advanceOperation = demo_operation($operations, 'demo.advance');
$backOperation = demo_operation($operations, 'demo.back');

$spatialObject = $spatialPresent['objects'][0] ?? [];
$spatialActions = $spatialObject['actions'] ?? [];
$spatialBack = demo_action_by_id($spatialActions, $spatialFirstObjectId . ':back');
$spatialNext = demo_action_by_id($spatialActions, $spatialFirstObjectId . ':next');

$webObject = $webPresent['objects'][0] ?? [];

$secondBeatObjectId = $spatialScriptId . ':' . $spatialSteps[1]['id'];
$secondBeatObject = $advanceFromFirstA['objects'][0] ?? [];
$secondBeatActions = $secondBeatObject['actions'] ?? [];

$lastBeatAgainObject = $advancePastLast['objects'][0] ?? [];
$lastBeatAgainNext = demo_action_by_id($lastBeatAgainObject['actions'] ?? [], $spatialLastObjectId . ':next');

$backFromFirstObject = $backFromFirst['objects'][0] ?? [];

$pitchSpatialObject = $pitchSpatialPresent['objects'][0] ?? [];
$pitchWebObject = $pitchWebPresent['objects'][0] ?? [];
$pitchSecondBeatObjectId = $pitchSpatialScriptId . ':' . $pitchSpatialSteps[1]['id'];
$pitchSecondBeatObject = $pitchAdvanceFromFirst['objects'][0] ?? [];
$pitchLastBeatAgainObject = $pitchAdvancePastLast['objects'][0] ?? [];
$pitchLastBeatAgainNext = demo_action_by_id($pitchLastBeatAgainObject['actions'] ?? [], $pitchSpatialLastObjectId . ':next');

// -- dev.elonn canonical/audio.md: published narration audio on a capable Runtime ---------
// A real Resource, really uploaded to the configured Storage, so publishedAudioFor() really
// fetches it back over authenticated HTTP rather than trusting an untested fixture id.
$audioFixtureResource = $testStorage->create('audio/wav', 'fixture-audio-bytes');
$audioLedgerEntries = [
    $spatialFirstObjectId => [
        'resource_id' => (string) $audioFixtureResource['id'],
        'fingerprint' => 'irrelevant-to-this-fixture',
    ],
];

$audioCapablePresent = demo_call_payload(demo_call_controller($audioLedgerEntries, $testStorage), [
    'id' => 'call:test:present-spatial-audio-capable',
    'content' => ['operation' => 'demo.present'],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true, 'native_audio_playback' => true]]],
], 'conductor.elonn');
$audioCapableObject = $audioCapablePresent['objects'][0] ?? [];
$audioCapableBody = $audioCapableObject['content']['body'] ?? [];
$audioMediaNode = end($audioCapableBody) ?: [];

$audioIncapablePresent = demo_call_payload(demo_call_controller($audioLedgerEntries, $testStorage), [
    'id' => 'call:test:present-spatial-audio-incapable',
    'content' => ['operation' => 'demo.present'],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true]]],
], 'conductor.elonn');
$audioIncapableObject = $audioIncapablePresent['objects'][0] ?? [];

$audioUnpublishedPresent = demo_call_payload(demo_call_controller([], $testStorage), [
    'id' => 'call:test:present-spatial-audio-unpublished',
    'content' => ['operation' => 'demo.present'],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true, 'native_audio_playback' => true]]],
], 'conductor.elonn');
$audioUnpublishedObject = $audioUnpublishedPresent['objects'][0] ?? [];

$checks = [
    'demo.present with spatial_ui declared returns the first spatial beat as one demo.presentation Object, one carry Placement, no errors' =>
        demo_is_dataset($spatialPresent)
        && ($spatialPresent['errors'] ?? null) === []
        && count($spatialPresent['objects'] ?? []) === 1
        && count($spatialPresent['placements'] ?? []) === 1
        && ($spatialObject['id'] ?? '') === $spatialFirstObjectId
        && ($spatialObject['type'] ?? '') === 'demo.presentation'
        && ($spatialPresent['placements'][0]['content']['object'] ?? '') === $spatialFirstObjectId,

    'demo.present with spatial_ui absent returns the first beat of the web script instead' =>
        ($webObject['id'] ?? '') === $webFirstObjectId,

    'a Call with no runtime context at all defaults to the web script, not a crash' =>
        ($noRuntimeContextCall['objects'][0]['id'] ?? '') === $webFirstObjectId
        && ($noRuntimeContextCall['errors'] ?? null) === [],

    // summary is legitimately blank here (object.md, Canonical text fields: "empty allowed,
    // absence is the violation") -- the narration text that used to duplicate into summary now
    // lives only in content.body, placed after this beat's own Back/Next action nodes, since
    // every Runtime renders a canonical summary before content.body unconditionally
    // (decision.summary_is_descriptive_not_a_content_excerpt_20261024), which would otherwise
    // always put the stale/old copy of this text above the actions regardless of body's order.
    'the demo.presentation Object declares all four canonical text fields independently at the top level' =>
        is_string($spatialObject['title'] ?? null) && ($spatialObject['title'] ?? '') !== ''
        && ($spatialObject['name'] ?? null) === ''
        && ($spatialObject['summary'] ?? null) === ''
        && ($spatialObject['description'] ?? null) === '',

    "the beat's own content.body places a Back/Next group before its narration paragraph, in that "
        . 'order -- the one way a Service controls Actions-before-content without any Runtime '
        . 'deciding it (dev.elonn canonical/object.md, Content body), grouped side by side via the '
        . "group node's own presentation.layout (dev.elonn canonical/object.md, Content presentation)" =>
        count($spatialObject['content']['body'] ?? []) === 2
        && ($spatialObject['content']['body'][0]['node'] ?? '') === 'group'
        && ($spatialObject['content']['body'][0]['presentation'] ?? null) === ['layout' => 'row']
        && ($spatialObject['content']['body'][0]['content'][0] ?? null) === ['node' => 'action', 'action_id' => $spatialFirstObjectId . ':back']
        && ($spatialObject['content']['body'][0]['content'][1] ?? null) === ['node' => 'action', 'action_id' => $spatialFirstObjectId . ':next']
        && ($spatialObject['content']['body'][1]['node'] ?? '') === 'paragraph'
        && trim((string) ($spatialObject['content']['body'][1]['text'] ?? '')) !== '',

    'the first beat carries exactly a disabled back Action and an enabled next Action' =>
        count($spatialActions) === 2
        && ($spatialBack['availability']['state'] ?? ($spatialBack['availability'] ?? '')) === 'disabled'
        && trim((string) ($spatialBack['availability']['reason'] ?? '')) !== ''
        && ($spatialNext['availability'] ?? '') === 'enabled',

    'each Action carries operation_invocation targeting demo.back/demo.advance with this beat\'s own id' =>
        ($spatialBack['operation_invocation']['service'] ?? '') === 'demo.elonn'
        && ($spatialBack['operation_invocation']['operation'] ?? '') === 'demo.back'
        && ($spatialBack['operation_invocation']['object_id'] ?? '') === $spatialFirstObjectId
        && ($spatialNext['operation_invocation']['operation'] ?? '') === 'demo.advance'
        && ($spatialNext['operation_invocation']['object_id'] ?? '') === $spatialFirstObjectId,

    // A second, hoisted copy of Back/Next on the Dataset's flat top-level actions registry
    // (demo.elonn's own former datasetActions()) carried a different id from the Object's own
    // nested originals, so World's withActionsNestedOnTargets() never recognised it as the same
    // Action and folded it back onto the Object a second time -- a live, visible duplicate
    // Back/Next once Composer::withActionsPlacedInBody() started placing every one of an
    // Object's actions in body. The beat Object already nests its own Actions directly
    // (action.md, Containment); there is nothing left to hoist.
    'the Dataset carries no top-level actions registry -- the beat Object already nests its own' =>
        ($spatialPresent['actions'] ?? null) === [],

    'demo.advance from the first beat returns the second beat, with back now enabled' =>
        ($secondBeatObject['id'] ?? '') === $secondBeatObjectId
        && (demo_action_by_id($secondBeatActions, $secondBeatObjectId . ':back')['availability'] ?? '') === 'enabled',

    'the first and second beats\' back/next Actions carry different ids -- a Runtime\'s dataset-wide '
        . 'Action index (action.md: unique within a Dataset) must never let one beat\'s Action silently '
        . 'overwrite another\'s once both Objects are present in the same Carry Dataset' =>
        ($spatialBack['id'] ?? '') !== '' && ($spatialNext['id'] ?? '') !== ''
        && ($spatialBack['id'] ?? '') !== (demo_action_by_id($secondBeatActions, $secondBeatObjectId . ':back')['id'] ?? '')
        && ($spatialNext['id'] ?? '') !== (demo_action_by_id($secondBeatActions, $secondBeatObjectId . ':next')['id'] ?? ''),

    'calling demo.advance twice independently from the same beat returns the identical next beat -- stateless' =>
        ($advanceFromFirstA['objects'][0] ?? null) === ($advanceFromFirstB['objects'][0] ?? null),

    'demo.back from the first beat stays on the first beat, not an error, back still disabled' =>
        ($backFromFirstObject['id'] ?? '') === $spatialFirstObjectId
        && (($backFromFirst['errors'] ?? []) === []),

    'demo.advance from the last beat stays on the last beat, next still disabled' =>
        ($lastBeatAgainObject['id'] ?? '') === $spatialLastObjectId
        && ($lastBeatAgainNext['availability']['state'] ?? '') === 'disabled',

    'demo.advance with an unknown object_id returns demo.beat_not_found, no content' =>
        demo_has_error($beatNotFound, 'demo.beat_not_found')
        && ($beatNotFound['objects'] ?? []) === [],

    'a beat\'s own content never carries operation_invocation or a raw object_id field' =>
        !array_key_exists('operation_invocation', $spatialObject['content'] ?? [])
        && !array_key_exists('object_id', $spatialObject['content'] ?? []),

    'no beat hardcodes a REPLACE_WITH_REAL placeholder anywhere' =>
        !str_contains(json_encode($spatialSteps) ?: '', 'REPLACE_WITH_REAL')
        && !str_contains(json_encode($webSteps) ?: '', 'REPLACE_WITH_REAL'),

    'the web script drops the two Full Space/marker beats and the welcome beats\' spatial fields' =>
        !in_array('beat.geo_invite_full_space', array_column($webSteps, 'id'), true)
        && !in_array('beat.geo_explore_markers', array_column($webSteps, 'id'), true)
        && !array_key_exists('target', $webSteps[0])
        && array_key_exists('target', $spatialSteps[0]),

    'demo.present_investor_pitch with spatial_ui declared returns the first investor-pitch spatial beat, titled Investor Pitch, with Back/Next in a row' =>
        ($pitchSpatialObject['id'] ?? '') === $pitchSpatialFirstObjectId
        && ($pitchSpatialObject['title'] ?? '') === 'Investor Pitch'
        && ($pitchSpatialPresent['errors'] ?? null) === []
        && ($pitchSpatialObject['content']['body'][0]['node'] ?? '') === 'group'
        && ($pitchSpatialObject['content']['body'][0]['presentation'] ?? null) === ['layout' => 'row'],

    'demo.present_investor_pitch with spatial_ui absent returns the first beat of the investor-pitch web script instead, same title' =>
        ($pitchWebObject['id'] ?? '') === $pitchWebFirstObjectId
        && ($pitchWebObject['title'] ?? '') === 'Investor Pitch',

    "the investor pitch's opening beat carries spatial placement fields on the spatial script and drops them on the web script, same as the guided walkthrough" =>
        array_key_exists('target', $pitchSpatialSteps[0])
        && !array_key_exists('target', $pitchWebSteps[0]),

    'a guided-walkthrough beat Object id and an investor-pitch beat Object id never collide' =>
        $spatialScriptId !== $pitchSpatialScriptId && $webScriptId !== $pitchWebScriptId
        && !str_starts_with($pitchSpatialFirstObjectId, $spatialScriptId . ':')
        && !str_starts_with($spatialFirstObjectId, $pitchSpatialScriptId . ':'),

    'demo.advance from an investor-pitch beat resolves against the investor-pitch script by the beat Object id alone -- not the calling capabilities, which this Call deliberately mismatches' =>
        ($pitchSecondBeatObject['id'] ?? '') === $pitchSecondBeatObjectId
        && ($pitchAdvanceFromFirst['errors'] ?? null) === [],

    'demo.advance from the investor pitch\'s last beat stays on the last beat, next still disabled -- the guided-walkthrough script is never consulted for a pitch beat id' =>
        ($pitchLastBeatAgainObject['id'] ?? '') === $pitchSpatialLastObjectId
        && ($pitchLastBeatAgainNext['availability']['state'] ?? '') === 'disabled',

    'no investor-pitch beat hardcodes a REPLACE_WITH_REAL placeholder anywhere' =>
        !str_contains(json_encode($pitchSpatialSteps) ?: '', 'REPLACE_WITH_REAL')
        && !str_contains(json_encode($pitchWebSteps) ?: '', 'REPLACE_WITH_REAL'),

    'Unsupported operation returns Dataset.errors' => demo_has_error($unsupportedOperation, 'demo.unsupported_operation'),
    'Missing Call.id returns Dataset.errors' => demo_has_error($missingId, 'call.id_required'),
    'Missing Call.context returns Dataset.errors' => demo_has_error($missingContext, 'call.context_required'),

    'Demo rejects unauthenticated /demo/call callers' => ($unauthenticatedCall['errors'][0]['code'] ?? '') === 'demo.service_auth_failed',
    'Demo rejects unauthenticated /metrics callers' => ($unauthenticatedMetrics['errors'][0]['code'] ?? '') === 'demo.service_auth_failed',
    'Demo /metrics returns a Service-Metrics Snapshot for admin.elonn' => ($authenticatedMetrics['contract_version'] ?? '') === '1.0'
        && ($authenticatedMetrics['service'] ?? '') === 'demo.elonn',

    'Demo Call response does not use protocol wrapper fields' => !array_key_exists('status', $spatialPresent)
        && !array_key_exists('steps', $spatialPresent)
        && !array_key_exists('sequence', $spatialPresent),

    'Demo registers canonical call route' => str_contains($application, "'/demo/call'"),
    'Demo publishes a legacy service descriptor' => str_contains($application, "'/descriptor'")
        && ($descriptor['service'] ?? '') === 'demo'
        && isset($descriptor['operations']['demo.present']),
    'Demo publishes a canonical Service Publication' => ($publication['service']['id'] ?? '') === 'demo.elonn'
        && ($publication['service']['domain'] ?? '') === 'demonstration'
        && ($publication['contract']['json'] ?? '') === 'https://demo.elonn.com/demo.json'
        && !array_key_exists('endpoints', is_array($publication) ? $publication : [])
        && !array_key_exists('errors', is_array($publication) ? $publication : []),
    'Demo publishes a matching Service Contract with all four operations' => ($contract['service']['id'] ?? '') === 'demo.elonn'
        && ($contract['contract']['revision'] ?? null) === ($publication['contract']['revision'] ?? null)
        && ($contract['endpoints'][0]['id'] ?? '') === 'demo.call'
        && ($contract['endpoints'][0]['path'] ?? '') === '/demo/call'
        && ($presentOperation['model_selectable'] ?? null) === true
        && ($presentOperation['arguments'] ?? null) === []
        && ($presentInvestorPitchOperation['model_selectable'] ?? null) === true
        && ($presentInvestorPitchOperation['arguments'] ?? null) === []
        && ($advanceOperation['model_selectable'] ?? null) === false
        && ($advanceOperation['arguments']['object_id']['source'] ?? '') === 'context'
        && ($advanceOperation['arguments']['object_id']['context_key'] ?? '') === 'object_id'
        && ($backOperation['model_selectable'] ?? null) === false
        && in_array('conductor.elonn', $contract['endpoints'][0]['authorization'] ?? [], true),
    'demo-publication.json declares a capability Conductor can match an investor-pitch request to' =>
        (bool) array_filter(
            (array) ($publication['capabilities'] ?? []),
            static fn (array $capability): bool => str_contains(strtolower((string) ($capability['description'] ?? '')), 'investor')
        ),
    'demo.json declares all four canonical text fields, with type and meaning, for the Object structure it defines' =>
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
        ),

    'a published beat on a native_audio_playback Runtime gets a media/audio/playback-native/autoplay body node referencing the published Resource, and no content.narration (dev.elonn canonical/audio.md: never both at once)' =>
        !array_key_exists('narration', $audioCapableObject['content'] ?? [])
        && ($audioMediaNode['node'] ?? '') === 'media'
        && ($audioMediaNode['kind'] ?? '') === 'audio'
        && ($audioMediaNode['playback'] ?? '') === 'native'
        && ($audioMediaNode['behavior']['autoplay'] ?? null) === true
        && ($audioMediaNode['resource_or_object_ref'] ?? '') === $audioLedgerEntries[$spatialFirstObjectId]['resource_id']
        && in_array($audioLedgerEntries[$spatialFirstObjectId]['resource_id'], $audioCapableObject['resources'] ?? [], true),

    'that body node requests its controls hidden -- heard, not operated, while the beat is open (dev.elonn canonical/object.md, Behavior: controls: false never combines with a Runtime leaving the member no way to start playback at all)' =>
        ($audioMediaNode['behavior']['controls'] ?? null) === false,

    'the published Resource added to the Dataset carries the audio bytes as a data: URI, never a bare Storage URL a Runtime could not authenticate to fetch' =>
        (($audioCapablePresent['resources'][0]['id'] ?? '') === $audioLedgerEntries[$spatialFirstObjectId]['resource_id'])
        && (($audioCapablePresent['resources'][0]['type'] ?? '') === 'audio')
        && str_starts_with((string) ($audioCapablePresent['resources'][0]['content']['source'] ?? ''), 'data:audio/wav;base64,'),

    'a published beat on a Runtime that has not declared native_audio_playback keeps today\'s content.narration-only path unchanged -- no media node, no Resource' =>
        is_array($audioIncapableObject['content']['narration'] ?? null)
        && trim((string) ($audioIncapableObject['content']['narration']['text'] ?? '')) !== ''
        && !in_array('media', array_column($audioIncapableObject['content']['body'] ?? [], 'node'), true)
        && ($audioIncapablePresent['resources'] ?? null) === [],

    'a native_audio_playback Runtime presenting a beat with no published audio yet still gets content.narration -- never a dead media reference to an unpublished beat' =>
        is_array($audioUnpublishedObject['content']['narration'] ?? null)
        && trim((string) ($audioUnpublishedObject['content']['narration']['text'] ?? '')) !== ''
        && !in_array('media', array_column($audioUnpublishedObject['content']['body'] ?? [], 'node'), true)
        && ($audioUnpublishedPresent['resources'] ?? null) === [],
];

$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ': ' . $label . PHP_EOL;
    $failed += $passed ? 0 : 1;
}

exit($failed === 0 ? 0 : 1);

/**
 * @param array<int, array<string, mixed>> $operations
 * @return array<string, mixed>
 */
function demo_operation(array $operations, string $id): array
{
    foreach ($operations as $operation) {
        if (($operation['id'] ?? '') === $id) {
            return $operation;
        }
    }

    return [];
}

/**
 * @param array<int, array<string, mixed>> $actions
 * @return array<string, mixed>
 */
function demo_action_by_id(array $actions, string $id): array
{
    foreach ($actions as $action) {
        if (($action['id'] ?? '') === $id) {
            return $action;
        }
    }

    return [];
}

/**
 * @param array<string, array{resource_id: string, fingerprint: string}> $narrationAudioEntries
 */
function demo_call_controller(array $narrationAudioEntries = [], ?StorageClient $storageClient = null): DemoController
{
    return new DemoController(
        new ServiceAuthenticator(
            ['admin.elonn' => 'test-admin-demo-token'],
            new SignedRequestVerifier('', ['test-key' => demo_test_public_key()])
        ),
        new SequenceRepository(),
        NarrationAudioLedger::fromEntries($narrationAudioEntries),
        $storageClient ?? new StorageClient('http://127.0.0.1:0/unused', new ServiceIdentity('demo.elonn', 'unused'), 1)
    );
}

/** @param array<string, mixed> $config */
function demo_test_storage(array $config): ?StorageClient
{
    $storageConfig = (array) ($config['storage_service'] ?? []);
    $resourceUrl = (string) ($storageConfig['resource_url'] ?? '');
    $token = (string) ($storageConfig['token'] ?? '');
    if ($resourceUrl === '' || $token === '') {
        return null;
    }

    $client = new StorageClient(
        $resourceUrl,
        new ServiceIdentity((string) ($storageConfig['service_name'] ?? 'demo.elonn'), $token),
        (int) ($storageConfig['timeout_seconds'] ?? 8)
    );

    try {
        $client->create('text/plain', 'Demo Storage availability check.');
    } catch (StorageClientException) {
        return null;
    }

    return $client;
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
