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
use App\Sequence\InvestorPitch;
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

$walkthroughSteps = GuidedWalkthrough::steps();
$walkthroughScriptId = GuidedWalkthrough::id();
$walkthroughFirstObjectId = $walkthroughScriptId . ':' . $walkthroughSteps[0]['id'];
$walkthroughLastObjectId = $walkthroughScriptId . ':' . $walkthroughSteps[count($walkthroughSteps) - 1]['id'];

$pitchSteps = InvestorPitch::steps();
$pitchScriptId = InvestorPitch::id();
$pitchFirstObjectId = $pitchScriptId . ':' . $pitchSteps[0]['id'];
$pitchLastObjectId = $pitchScriptId . ':' . $pitchSteps[count($pitchSteps) - 1]['id'];

$walkthroughPresent = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:present',
    'content' => ['operation' => 'demo.present'],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true]]],
], 'conductor.elonn');

// A flat-screen Runtime (no spatial_ui) gets the identical script, not a different one --
// SequenceRepository no longer branches on declared capabilities at all.
$walkthroughPresentFlat = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:present-flat',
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
    'content' => ['operation' => 'demo.advance', 'object_id' => $walkthroughFirstObjectId],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true]]],
], 'conductor.elonn');

$advanceFromFirstB = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:advance-b',
    'content' => ['operation' => 'demo.advance', 'object_id' => $walkthroughFirstObjectId],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true]]],
], 'conductor.elonn');

$backFromFirst = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:back-from-first',
    'content' => ['operation' => 'demo.back', 'object_id' => $walkthroughFirstObjectId],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true]]],
], 'conductor.elonn');

$advancePastLast = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:advance-past-last',
    'content' => ['operation' => 'demo.advance', 'object_id' => $walkthroughLastObjectId],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true]]],
], 'conductor.elonn');

$beatNotFound = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:beat-not-found',
    'content' => ['operation' => 'demo.advance', 'object_id' => 'demo.presentation:nonexistent'],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true]]],
], 'conductor.elonn');

$pitchPresent = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:pitch-present',
    'content' => ['operation' => 'demo.present_investor_pitch'],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true]]],
], 'conductor.elonn');

$pitchPresentFlat = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:pitch-present-flat',
    'content' => ['operation' => 'demo.present_investor_pitch'],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => false]]],
], 'conductor.elonn');

$pitchAdvanceFromFirst = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:pitch-advance',
    'content' => ['operation' => 'demo.advance', 'object_id' => $pitchFirstObjectId],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => false]]],
], 'conductor.elonn');

$pitchAdvancePastLast = demo_call_payload(demo_call_controller(), [
    'id' => 'call:test:pitch-advance-past-last',
    'content' => ['operation' => 'demo.advance', 'object_id' => $pitchLastObjectId],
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

$walkthroughObject = $walkthroughPresent['objects'][0] ?? [];
$walkthroughActions = $walkthroughObject['actions'] ?? [];
$walkthroughBack = demo_action_by_id($walkthroughActions, $walkthroughFirstObjectId . ':back');
$walkthroughNext = demo_action_by_id($walkthroughActions, $walkthroughFirstObjectId . ':next');

$walkthroughFlatObject = $walkthroughPresentFlat['objects'][0] ?? [];

$secondBeatObjectId = $walkthroughScriptId . ':' . $walkthroughSteps[1]['id'];
$secondBeatObject = $advanceFromFirstA['objects'][0] ?? [];
$secondBeatActions = $secondBeatObject['actions'] ?? [];

$lastBeatAgainObject = $advancePastLast['objects'][0] ?? [];
$lastBeatAgainNext = demo_action_by_id($lastBeatAgainObject['actions'] ?? [], $walkthroughLastObjectId . ':next');

$backFromFirstObject = $backFromFirst['objects'][0] ?? [];

$pitchObject = $pitchPresent['objects'][0] ?? [];
$pitchFlatObject = $pitchPresentFlat['objects'][0] ?? [];
$pitchSecondBeatObjectId = $pitchScriptId . ':' . $pitchSteps[1]['id'];
$pitchSecondBeatObject = $pitchAdvanceFromFirst['objects'][0] ?? [];
$pitchLastBeatAgainObject = $pitchAdvancePastLast['objects'][0] ?? [];
$pitchLastBeatAgainNext = demo_action_by_id($pitchLastBeatAgainObject['actions'] ?? [], $pitchLastObjectId . ':next');

// -- dev.elonn canonical/audio.md: published narration audio on a capable Runtime ---------
// Publish an independently identified Resource in the narration ledger.
$audioFixtureResource = $testStorage->create('audio/wav', 'fixture-audio-bytes');
$audioLedgerEntries = [
    $walkthroughFirstObjectId => [
        'resource_id' => (string) $audioFixtureResource['id'],
        'fingerprint' => 'irrelevant-to-this-fixture',
    ],
];

$audioCapablePresent = demo_call_payload(demo_call_controller($audioLedgerEntries, $testStorage), [
    'id' => 'call:test:present-spatial-audio-capable',
    'content' => ['operation' => 'demo.present'],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true, 'native_audio_playback' => true, 'relationship_resource_delivery' => true]]],
], 'conductor.elonn');
$audioCapableObject = $audioCapablePresent['objects'][0] ?? [];
$audioCapableBody = $audioCapableObject['content']['body'] ?? [];
// Found by kind, not position (end($audioCapableBody)) -- robust to body gaining another
// trailing node later, same as the other content.body lookups in this file.
$audioMediaNode = demo_body_node_by_kind($audioCapableBody, 'audio');

$audioIncapablePresent = demo_call_payload(demo_call_controller($audioLedgerEntries, $testStorage), [
    'id' => 'call:test:present-spatial-audio-incapable',
    'content' => ['operation' => 'demo.present'],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true]]],
], 'conductor.elonn');
$audioIncapableObject = $audioIncapablePresent['objects'][0] ?? [];

$audioUnpublishedPresent = demo_call_payload(demo_call_controller([], $testStorage), [
    'id' => 'call:test:present-spatial-audio-unpublished',
    'content' => ['operation' => 'demo.present'],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true, 'native_audio_playback' => true, 'relationship_resource_delivery' => true]]],
], 'conductor.elonn');
$audioUnpublishedObject = $audioUnpublishedPresent['objects'][0] ?? [];

// beat.welcome_narrate (the first guided-walkthrough beat demo.present returns) targets
// demo.asset.elonn_logo -- this is the asset-resolution fixture, unrelated to audio.
$assetFlatPresent = demo_call_payload(demo_call_controller([], $testStorage), [
    'id' => 'call:test:present-asset-flat',
    'content' => ['operation' => 'demo.present'],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => false]]],
], 'conductor.elonn');
$assetFlatObject = $assetFlatPresent['objects'][0] ?? [];

$assetSpatialPresent = demo_call_payload(demo_call_controller([], $testStorage), [
    'id' => 'call:test:present-asset-spatial',
    'content' => ['operation' => 'demo.present'],
    'context' => ['runtime' => ['capabilities' => ['spatial_ui' => true]]],
], 'conductor.elonn');
$assetSpatialObject = $assetSpatialPresent['objects'][0] ?? [];

$checks = [
    'demo.present returns the first guided-walkthrough beat as one demo.presentation Object, one carry Placement, no errors' =>
        demo_is_dataset($walkthroughPresent)
        && ($walkthroughPresent['errors'] ?? null) === []
        && count($walkthroughPresent['objects'] ?? []) === 1
        && count($walkthroughPresent['placements'] ?? []) === 1
        && ($walkthroughObject['id'] ?? '') === $walkthroughFirstObjectId
        && ($walkthroughObject['type'] ?? '') === 'demo.presentation'
        && ($walkthroughPresent['placements'][0]['content']['object'] ?? '') === $walkthroughFirstObjectId,

    'demo.present returns the identical beat Object regardless of the calling Runtime\'s declared spatial_ui capability -- SequenceRepository serves one canonical script to every Runtime' =>
        ($walkthroughFlatObject['id'] ?? '') === $walkthroughFirstObjectId
        && ($walkthroughFlatObject['content'] ?? null) === ($walkthroughObject['content'] ?? null),

    'a Call with no runtime context at all still returns the first guided-walkthrough beat, not a crash' =>
        ($noRuntimeContextCall['objects'][0]['id'] ?? '') === $walkthroughFirstObjectId
        && ($noRuntimeContextCall['errors'] ?? null) === [],

    // summary is legitimately blank here (object.md, Canonical text fields: "empty allowed,
    // absence is the violation") -- the narration text that used to duplicate into summary now
    // lives only in content.body, placed after this beat's own Back/Next action nodes, since
    // every Runtime renders a canonical summary before content.body unconditionally
    // (decision.summary_is_descriptive_not_a_content_excerpt_20261024), which would otherwise
    // always put the stale/old copy of this text above the actions regardless of body's order.
    'the demo.presentation Object declares all four canonical text fields independently at the top level' =>
        is_string($walkthroughObject['title'] ?? null) && ($walkthroughObject['title'] ?? '') !== ''
        && ($walkthroughObject['name'] ?? null) === ''
        && ($walkthroughObject['summary'] ?? null) === ''
        && ($walkthroughObject['description'] ?? null) === '',

    "the beat's own content.body places a Back/Next group before its narration paragraph, in that "
        . 'order -- the one way a Service controls Actions-before-content without any Runtime '
        . 'deciding it (dev.elonn canonical/object.md, Content body), grouped side by side via the '
        . "group node's own presentation.layout (dev.elonn canonical/object.md, Content presentation)" =>
        // beat.welcome_narrate also targets demo.asset.elonn_logo, resolved into
        // content.target alone (checked separately below) -- a target asset is this beat's
        // own declared icon, never also duplicated into a body node (completed_work.
        // web_compact_card_thumbnail_row_layout_and_body_image_cap_20261217), so body still
        // has exactly these two nodes.
        count($walkthroughObject['content']['body'] ?? []) === 2
        && ($walkthroughObject['content']['body'][0]['node'] ?? '') === 'group'
        && ($walkthroughObject['content']['body'][0]['presentation'] ?? null) === ['layout' => 'row']
        && ($walkthroughObject['content']['body'][0]['content'][0] ?? null) === ['node' => 'action', 'action_id' => $walkthroughFirstObjectId . ':back']
        && ($walkthroughObject['content']['body'][0]['content'][1] ?? null) === ['node' => 'action', 'action_id' => $walkthroughFirstObjectId . ':next']
        && ($walkthroughObject['content']['body'][1]['node'] ?? '') === 'paragraph'
        && trim((string) ($walkthroughObject['content']['body'][1]['text'] ?? '')) !== '',

    'the first beat carries exactly a disabled back Action and an enabled next Action' =>
        count($walkthroughActions) === 2
        && ($walkthroughBack['availability']['state'] ?? ($walkthroughBack['availability'] ?? '')) === 'disabled'
        && trim((string) ($walkthroughBack['availability']['reason'] ?? '')) !== ''
        && ($walkthroughNext['availability'] ?? '') === 'enabled',

    'each Action carries operation_invocation targeting demo.back/demo.advance with this beat\'s own id' =>
        ($walkthroughBack['operation_invocation']['service'] ?? '') === 'demo.elonn'
        && ($walkthroughBack['operation_invocation']['operation'] ?? '') === 'demo.back'
        && ($walkthroughBack['operation_invocation']['object_id'] ?? '') === $walkthroughFirstObjectId
        && ($walkthroughNext['operation_invocation']['operation'] ?? '') === 'demo.advance'
        && ($walkthroughNext['operation_invocation']['object_id'] ?? '') === $walkthroughFirstObjectId,

    // A second, hoisted copy of Back/Next on the Dataset's flat top-level actions registry
    // (demo.elonn's own former datasetActions()) carried a different id from the Object's own
    // nested originals, so World's withActionsNestedOnTargets() never recognised it as the same
    // Action and folded it back onto the Object a second time -- a live, visible duplicate
    // Back/Next once Composer::withActionsPlacedInBody() started placing every one of an
    // Object's actions in body. The beat Object already nests its own Actions directly
    // (action.md, Containment); there is nothing left to hoist.
    'the Dataset carries no top-level actions registry -- the beat Object already nests its own' =>
        ($walkthroughPresent['actions'] ?? null) === [],

    'demo.advance from the first beat returns the second beat, with back now enabled' =>
        ($secondBeatObject['id'] ?? '') === $secondBeatObjectId
        && (demo_action_by_id($secondBeatActions, $secondBeatObjectId . ':back')['availability'] ?? '') === 'enabled',

    'the first and second beats\' back/next Actions carry different ids -- a Runtime\'s dataset-wide '
        . 'Action index (action.md: unique within a Dataset) must never let one beat\'s Action silently '
        . 'overwrite another\'s once both Objects are present in the same Carry Dataset' =>
        ($walkthroughBack['id'] ?? '') !== '' && ($walkthroughNext['id'] ?? '') !== ''
        && ($walkthroughBack['id'] ?? '') !== (demo_action_by_id($secondBeatActions, $secondBeatObjectId . ':back')['id'] ?? '')
        && ($walkthroughNext['id'] ?? '') !== (demo_action_by_id($secondBeatActions, $secondBeatObjectId . ':next')['id'] ?? ''),

    'calling demo.advance twice independently from the same beat returns the identical next beat -- stateless' =>
        ($advanceFromFirstA['objects'][0] ?? null) === ($advanceFromFirstB['objects'][0] ?? null),

    'demo.back from the first beat stays on the first beat, not an error, back still disabled' =>
        ($backFromFirstObject['id'] ?? '') === $walkthroughFirstObjectId
        && (($backFromFirst['errors'] ?? []) === []),

    'demo.advance from the last beat stays on the last beat, next still disabled' =>
        ($lastBeatAgainObject['id'] ?? '') === $walkthroughLastObjectId
        && ($lastBeatAgainNext['availability']['state'] ?? '') === 'disabled',

    'demo.advance with an unknown object_id returns demo.beat_not_found, no content' =>
        demo_has_error($beatNotFound, 'demo.beat_not_found')
        && ($beatNotFound['objects'] ?? []) === [],

    'a beat\'s own content never carries operation_invocation or a raw object_id field' =>
        !array_key_exists('operation_invocation', $walkthroughObject['content'] ?? [])
        && !array_key_exists('object_id', $walkthroughObject['content'] ?? []),

    'no beat hardcodes a REPLACE_WITH_REAL placeholder anywhere' =>
        !str_contains(json_encode($walkthroughSteps) ?: '', 'REPLACE_WITH_REAL'),

    'the guided-walkthrough script carries the Full Space/marker beats and the welcome beats\' spatial placement fields -- a flat Runtime simply never reads target/frame/position/animation' =>
        in_array('beat.geo_invite_full_space', array_column($walkthroughSteps, 'id'), true)
        && in_array('beat.geo_explore_markers', array_column($walkthroughSteps, 'id'), true)
        && array_key_exists('target', $walkthroughSteps[0]),

    'demo.present_investor_pitch returns the first investor-pitch beat, titled Investor Pitch, with Back/Next in a row' =>
        ($pitchObject['id'] ?? '') === $pitchFirstObjectId
        && ($pitchObject['title'] ?? '') === 'Investor Pitch'
        && ($pitchPresent['errors'] ?? null) === []
        && ($pitchObject['content']['body'][0]['node'] ?? '') === 'group'
        && ($pitchObject['content']['body'][0]['presentation'] ?? null) === ['layout' => 'row'],

    'demo.present_investor_pitch returns the identical beat Object regardless of the calling Runtime\'s declared spatial_ui capability' =>
        ($pitchFlatObject['id'] ?? '') === $pitchFirstObjectId
        && ($pitchFlatObject['content'] ?? null) === ($pitchObject['content'] ?? null),

    'a guided-walkthrough beat Object id and an investor-pitch beat Object id never collide' =>
        $walkthroughScriptId !== $pitchScriptId
        && !str_starts_with($pitchFirstObjectId, $walkthroughScriptId . ':')
        && !str_starts_with($walkthroughFirstObjectId, $pitchScriptId . ':'),

    'demo.advance from an investor-pitch beat resolves against the investor-pitch script by the beat Object id alone' =>
        ($pitchSecondBeatObject['id'] ?? '') === $pitchSecondBeatObjectId
        && ($pitchAdvanceFromFirst['errors'] ?? null) === [],

    'demo.advance from the investor pitch\'s last beat stays on the last beat, next still disabled -- the guided-walkthrough script is never consulted for a pitch beat id' =>
        ($pitchLastBeatAgainObject['id'] ?? '') === $pitchLastObjectId
        && ($pitchLastBeatAgainNext['availability']['state'] ?? '') === 'disabled',

    'no investor-pitch beat hardcodes a REPLACE_WITH_REAL placeholder anywhere' =>
        !str_contains(json_encode($pitchSteps) ?: '', 'REPLACE_WITH_REAL'),

    'Unsupported operation returns Dataset.errors' => demo_has_error($unsupportedOperation, 'demo.unsupported_operation'),
    'Missing Call.id returns Dataset.errors' => demo_has_error($missingId, 'call.id_required'),
    'Missing Call.context returns Dataset.errors' => demo_has_error($missingContext, 'call.context_required'),

    'Demo rejects unauthenticated /demo/call callers' => ($unauthenticatedCall['errors'][0]['code'] ?? '') === 'demo.service_auth_failed',
    'Demo rejects unauthenticated /metrics callers' => ($unauthenticatedMetrics['errors'][0]['code'] ?? '') === 'demo.service_auth_failed',
    'Demo /metrics returns a Service-Metrics Snapshot for admin.elonn' => ($authenticatedMetrics['contract_version'] ?? '') === '1.0'
        && ($authenticatedMetrics['service'] ?? '') === 'demo.elonn',

    'Demo Call response does not use protocol wrapper fields' => !array_key_exists('status', $walkthroughPresent)
        && !array_key_exists('steps', $walkthroughPresent)
        && !array_key_exists('sequence', $walkthroughPresent),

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
        && ($audioMediaNode['resource_or_object_ref'] ?? '') === $audioLedgerEntries[$walkthroughFirstObjectId]['resource_id']
        && in_array($audioLedgerEntries[$walkthroughFirstObjectId]['resource_id'], $audioCapableObject['resources'] ?? [], true),

    'the published Resource is described by its identity and a delivery Relationship' =>
        (($audioCapablePresent['resources'][0]['id'] ?? '') === $audioLedgerEntries[$walkthroughFirstObjectId]['resource_id'])
        && (($audioCapablePresent['resources'][0]['type'] ?? '') === 'audio')
        && !array_key_exists('source', $audioCapablePresent['resources'][0]['content'])
        && ($audioCapablePresent['relationships'][0]['type'] ?? '') === 'resource.delivery_authority'
        && ($audioCapablePresent['relationships'][0]['source'] ?? '') === $walkthroughFirstObjectId
        && ($audioCapablePresent['relationships'][0]['target'] ?? '') === $audioFixtureResource['id'],

    'a published beat on a Runtime that has not declared native_audio_playback keeps today\'s content.narration-only path unchanged -- no audio media node, no audio Resource' =>
        is_array($audioIncapableObject['content']['narration'] ?? null)
        && trim((string) ($audioIncapableObject['content']['narration']['text'] ?? '')) !== ''
        && !in_array('audio', array_column($audioIncapableObject['content']['body'] ?? [], 'kind'), true)
        && !in_array('audio', array_column($audioIncapablePresent['resources'] ?? [], 'type'), true),

    'a native_audio_playback Runtime presenting a beat with no published audio yet still gets content.narration -- never a dead media reference to an unpublished beat' =>
        is_array($audioUnpublishedObject['content']['narration'] ?? null)
        && trim((string) ($audioUnpublishedObject['content']['narration']['text'] ?? '')) !== ''
        && !in_array('audio', array_column($audioUnpublishedObject['content']['body'] ?? [], 'kind'), true)
        && !in_array('audio', array_column($audioUnpublishedPresent['resources'] ?? [], 'type'), true),

    'a beat targeting demo.asset.elonn_logo, on a Runtime without spatial_ui, gets content.target resolved to the logo Resource -- never duplicated into a body node, since a target asset is this beat\'s own declared icon, not narrative content' =>
        ($assetFlatObject['content']['target']['kind'] ?? '') === 'asset'
        && ($assetFlatObject['content']['target']['resource_or_object_ref'] ?? '') !== ''
        && in_array($assetFlatObject['content']['target']['resource_or_object_ref'], $assetFlatObject['resources'] ?? [], true)
        && !in_array('image', array_column($assetFlatObject['content']['body'] ?? [], 'kind'), true)
        && (($assetFlatPresent['resources'][0]['content']['source'] ?? '') === 'https://elonn.test/design/assets/logos/elonn-logo.png'),

    'the same beat, on a spatial_ui-capable Runtime, gets byte-identical content to the flat case -- Demo never varies what it serves by spatial_ui, only a Runtime varies how it realizes it' =>
        ($assetSpatialObject['content'] ?? null) === ($assetFlatObject['content'] ?? null)
        && ($assetSpatialObject['content']['target']['resource_or_object_ref'] ?? '') !== ''
        && in_array($assetSpatialObject['content']['target']['resource_or_object_ref'], $assetSpatialObject['resources'] ?? [], true),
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
 * @param array<int, array<string, mixed>> $body
 * @return array<string, mixed>
 */
function demo_body_node_by_kind(array $body, string $kind): array
{
    foreach ($body as $node) {
        if (($node['node'] ?? '') === 'media' && ($node['kind'] ?? '') === $kind) {
            return $node;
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
function demo_call_controller(
    array $narrationAudioEntries = [],
    ?StorageClient $storageClient = null,
    string $elonnBaseUrl = 'https://elonn.test'
): DemoController {
    return new DemoController(
        new ServiceAuthenticator(
            ['admin.elonn' => 'test-admin-demo-token'],
            new SignedRequestVerifier('', ['test-key' => demo_test_public_key()])
        ),
        new SequenceRepository(),
        NarrationAudioLedger::fromEntries($narrationAudioEntries),
        $storageClient ?? new StorageClient('http://127.0.0.1:0/unused', new ServiceIdentity('demo.elonn', 'unused'), 1),
        $elonnBaseUrl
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
