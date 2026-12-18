<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Narration\NarrationAudioLedger;
use App\Security\ServiceAuthenticator;
use App\Sequence\GuidedWalkthrough;
use App\Sequence\InvestorPitch;
use App\Sequence\SequenceRepository;
use App\Storage\StorageClient;
use Throwable;

final class DemoController
{
    public function __construct(
        private readonly ServiceAuthenticator $serviceAuthenticator,
        private readonly SequenceRepository $sequenceRepository,
        private readonly NarrationAudioLedger $narrationAudioLedger,
        private readonly StorageClient $storageClient,
        private readonly string $elonnBaseUrl,
    ) {
    }

    /**
     * A beat's `target.ref` (kind: asset) namespace -- every ref this Service currently
     * knows how to resolve, mapped to its real file under elonn.local/elonn.com's own
     * public design-token assets.
     */
    private const ASSET_PATHS = [
        'demo.asset.elonn_logo' => '/design/assets/logos/elonn-logo.png',
    ];

    public function health(Request $request): Response
    {
        $this->allowRuntimeOrigin();

        return Response::text('ok');
    }

    public function metrics(Request $request): Response
    {
        $this->allowRuntimeOrigin();
        if ($this->serviceAuthenticator->authenticate($request) !== 'admin.elonn') {
            return Response::json([
                'errors' => [[
                    'code' => 'demo.service_auth_failed',
                    'class' => 'auth',
                    'message' => 'Authenticated admin service request is required.',
                ]],
            ], 401);
        }

        return Response::json([
            'contract_version' => '1.0',
            'service' => 'demo.elonn',
            'status' => 'ok',
            'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
            'response_time_ms' => 0.0,
            'custom_metrics' => [],
        ]);
    }

    /**
     * This Service's own current narration-publishing state (dev.elonn canonical/audio.md):
     * which beats have published audio, to which Resource, as of which fingerprint.
     * scripts/publish-narration-audio.php reads this over authenticated HTTP -- the same way
     * against any target environment -- to decide which beats still need (re)publishing,
     * instead of ever reading or writing a file on this Service's own disk from outside it.
     */
    public function narrationLedger(Request $request): Response
    {
        $this->allowRuntimeOrigin();
        if ($this->serviceAuthenticator->authenticate($request) !== 'admin.elonn') {
            return Response::json([
                'errors' => [[
                    'code' => 'demo.service_auth_failed',
                    'class' => 'auth',
                    'message' => 'Authenticated admin service request is required.',
                ]],
            ], 401);
        }

        return Response::json(['beats' => $this->narrationAudioLedger->toArray()]);
    }

    /**
     * Associates a beat with the Resource its approved narration audio was just published to
     * (dev.elonn canonical/audio.md) -- the one way this Service's own narration ledger is
     * ever changed. Called by scripts/publish-narration-audio.php over authenticated HTTP,
     * against whichever environment is the publish target; never by deploying code or
     * writing to this Service's disk from outside it. Confirms the Resource is actually
     * readable from this Service's own Storage before recording it, so the ledger can never
     * come to reference a Resource this Service could not, in turn, serve to a Runtime.
     */
    public function publishNarration(Request $request): Response
    {
        $this->allowRuntimeOrigin();
        if ($this->serviceAuthenticator->authenticate($request) !== 'admin.elonn') {
            return Response::json([
                'errors' => [[
                    'code' => 'demo.service_auth_failed',
                    'class' => 'auth',
                    'message' => 'Authenticated admin service request is required.',
                ]],
            ], 401);
        }

        $payload = $request->parsedBody();
        $beatId = trim((string) ($payload['beat_id'] ?? ''));
        $resourceId = trim((string) ($payload['resource_id'] ?? ''));
        $fingerprint = trim((string) ($payload['fingerprint'] ?? ''));
        if ($beatId === '' || $resourceId === '' || $fingerprint === '') {
            return Response::json([
                'errors' => [[
                    'code' => 'demo.narration_publish_invalid',
                    'class' => 'validation',
                    'message' => 'beat_id, resource_id and fingerprint are all required.',
                ]],
            ], 400);
        }

        try {
            $this->storageClient->content($resourceId);
        } catch (Throwable) {
            return Response::json([
                'errors' => [[
                    'code' => 'demo.narration_publish_resource_unreadable',
                    'class' => 'dependency',
                    'message' => 'Storage could not confirm the published Resource.',
                ]],
            ], 503);
        }

        $this->narrationAudioLedger->record($beatId, $resourceId, $fingerprint);
        try {
            $this->narrationAudioLedger->save();
        } catch (Throwable $exception) {
            return Response::json([
                'errors' => [[
                    'code' => 'demo.narration_ledger_save_failed',
                    'class' => 'dependency',
                    'message' => $exception->getMessage(),
                ]],
            ], 500);
        }

        return Response::json(['beat_id' => $beatId, 'resource_id' => $resourceId, 'published' => true]);
    }

    /**
     * canonical/administrative-interface.json: Demo's own administrative status, for Admin's
     * observation only. configuration.mutable, diagnostics, and control.{restart,drain} are
     * honestly reported as unavailable -- Demo implements none of them. Demo holds no database
     * and no provider dependency, so there is nothing to check beyond process liveness.
     */
    public function administrativeInterface(Request $request): Response
    {
        $this->allowRuntimeOrigin();
        if ($this->serviceAuthenticator->authenticate($request) !== 'admin.elonn') {
            return Response::json([
                'errors' => [[
                    'code' => 'demo.service_auth_failed',
                    'class' => 'auth',
                    'message' => 'Authenticated admin service request is required.',
                ]],
            ], 401);
        }

        $walkthroughSteps = GuidedWalkthrough::steps();
        $pitchSteps = InvestorPitch::steps();

        return Response::json([
            'component' => 'demo.elonn',
            'component_version' => '1',
            'deployment_id' => '',
            'status' => 'running',
            'health' => [
                'state' => 'healthy',
                'checks' => [
                    ['name' => 'guided_walkthrough_script', 'state' => 'healthy', 'detail' => count($walkthroughSteps) . ' beats loaded.'],
                    ['name' => 'investor_pitch_script', 'state' => 'healthy', 'detail' => count($pitchSteps) . ' beats loaded.'],
                ],
            ],
            'configuration' => [
                'inspectable' => [
                    'guided_walkthrough_script_id' => GuidedWalkthrough::id(),
                    'investor_pitch_script_id' => InvestorPitch::id(),
                ],
                'mutable' => [],
            ],
            'maintenance' => [
                'state' => 'normal',
                'reason' => '',
            ],
            'diagnostics' => [
                'available' => [],
            ],
            'control' => [
                'restart' => [
                    'state' => 'unavailable',
                    'reason' => 'Demo does not yet implement administrative restart.',
                ],
                'drain' => [
                    'state' => 'unavailable',
                    'reason' => 'Demo does not yet implement administrative drain.',
                ],
            ],
            'observed_at' => gmdate('Y-m-d\TH:i:s\Z'),
            'metadata' => (object) [],
        ]);
    }

    public function ready(Request $request): Response
    {
        $this->allowRuntimeOrigin();

        return Response::json(['ready' => true]);
    }

    public function call(Request $request): Response
    {
        $this->allowRuntimeOrigin();
        $caller = $this->serviceAuthenticator->authenticate($request);
        if (!in_array($caller, ['conductor.elonn'], true)) {
            return Response::json([
                'errors' => [[
                    'code' => 'demo.service_auth_failed',
                    'class' => 'auth',
                    'message' => 'Authenticated Conductor service request is required.',
                ]],
            ], 401);
        }

        $call = $request->parsedBody();
        $operation = $this->operationFromCall($call);

        $errors = $this->validateDemoCall($call);
        if ($errors !== []) {
            return Response::json($this->dataset([], [], [], [], [], $errors, [
                'service' => 'demo',
                'operation' => $operation,
            ]));
        }

        return match ($operation) {
            'demo.present' => Response::json($this->presentDataset($call)),
            'demo.present_investor_pitch' => Response::json($this->presentInvestorPitchDataset($call)),
            'demo.advance' => Response::json($this->advanceDataset($call, 1)),
            'demo.back' => Response::json($this->advanceDataset($call, -1)),
            default => Response::json($this->dataset([], [], [], [], [], [
                $this->error('demo.unsupported_operation', 'Demo supports operations demo.present, demo.present_investor_pitch, demo.advance, and demo.back.'),
            ], ['service' => 'demo', 'operation' => $operation])),
        };
    }

    // -- demo.present / demo.present_investor_pitch / demo.advance / demo.back --

    /**
     * @param array<string, mixed> $call
     * @return array<string, mixed>
     */
    private function presentDataset(array $call): array
    {
        $script = $this->sequenceRepository->scriptForFamily(SequenceRepository::GUIDED_WALKTHROUGH);

        return $this->beatDataset($call, $script, 0);
    }

    /**
     * @param array<string, mixed> $call
     * @return array<string, mixed>
     */
    private function presentInvestorPitchDataset(array $call): array
    {
        $script = $this->sequenceRepository->scriptForFamily(SequenceRepository::INVESTOR_PITCH);

        return $this->beatDataset($call, $script, 0);
    }

    /**
     * Stateless by construction: the beat to move to is computed purely from the Call's own
     * `object_id` (the beat the member is currently looking at, forwarded the same way
     * social.elonn.local's social.event.rsvp already gets its object_id -- Conductor's
     * ServicePlanner resolves a `context`-sourced argument from the dispatched Action's own
     * operation_invocation.object_id) and that id's own script's fixed order
     * (SequenceRepository::scriptForObjectId() -- the id already names its script). Demo keeps
     * no record of which beat any member was on.
     *
     * @param array<string, mixed> $call
     * @return array<string, mixed>
     */
    private function advanceDataset(array $call, int $direction): array
    {
        $objectId = (string) ($call['content']['object_id'] ?? '');
        $script = $this->sequenceRepository->scriptForObjectId($objectId);
        $beatId = $script === null ? null : $this->localBeatId($objectId, $script['id']);
        $position = $beatId === null ? null : $this->sequenceRepository->positionOf($script['steps'], $beatId);

        if ($position === null) {
            return $this->dataset([], [], [], [], [], [
                $this->error(
                    'demo.beat_not_found',
                    'The referenced beat is not part of the current demonstration.'
                ),
            ], [
                'service' => 'demo',
                'operation' => $direction > 0 ? 'demo.advance' : 'demo.back',
                'call_id' => (string) ($call['id'] ?? ''),
            ]);
        }

        return $this->beatDataset($call, $script, $position + $direction);
    }

    /**
     * Builds the Dataset for one beat Object -- the whole of what this demonstration ever
     * returns, present/advance/back alike. `next`/`back` are ordinary Actions on that Object
     * (dev.elonn canonical/action.md), disabled with a reason at either end of the script;
     * ActionLines/actionLinks already render a disabled Action correctly with no Runtime change.
     * Each Action's own id is scoped to this beat's objectId (action.md: "Every Action has a
     * unique identifier within a Dataset", not merely within its own Object) -- a prior beat's
     * Object stays in the member's growing Carry Dataset after an in-place demo.advance/demo.back
     * (World never discards a superseded beat, each one being a distinct Object id), so a bare
     * literal id like `back` repeated across beats collided in every Runtime's dataset-wide
     * Action index: whichever beat Object was indexed last silently overwrote every other beat's
     * same-named Action, surfacing live as a stale disabled-Back reason and Next/Back dispatching
     * against the wrong beat.
     *
     * @param array<string, mixed> $call
     * @param array{id: string, title: string, steps: list<array<string, mixed>>} $script
     * @return array<string, mixed>
     */
    private function beatDataset(array $call, array $script, int $index): array
    {
        $steps = $script['steps'];
        $count = count($steps);
        $index = max(0, min($index, $count - 1));
        $beat = $steps[$index];

        $objectId = $script['id'] . ':' . (string) $beat['id'];

        $actions = [
            $this->beatAction(
                $objectId . ':back',
                'Back',
                'demo.back',
                $objectId,
                $index > 0 ? 'enabled' : 'disabled',
                $index > 0 ? '' : 'This is the first beat.'
            ),
            $this->beatAction(
                $objectId . ':next',
                'Next',
                'demo.advance',
                $objectId,
                $index < $count - 1 ? 'enabled' : 'disabled',
                $index < $count - 1 ? '' : 'This is the last beat.'
            ),
        ];

        $narrationText = (string) ($beat['narration']['text'] ?? 'A guided walkthrough of Elonn.');

        // dev.elonn canonical/audio.md: prerecorded narration audio and speech synthesis are
        // never both requested for the same text. A capability-declaring, published beat gets
        // the media/autoplay node and no `content.narration` (nothing left for a Runtime's
        // speakNarrationFor()-style mechanism to read); anything else keeps today's
        // content.narration-only path unchanged -- never a reference an unpublished beat or an
        // incapable Runtime cannot resolve.
        $audio = ($this->callCapabilities($call)['native_audio_playback'] ?? false) === true
            ? $this->publishedAudioFor($objectId)
            : null;

        // content.body (below) always carries this as an ordinary flat media/image node too,
        // regardless of spatial_ui -- demo.present/demo.present_investor_pitch return the
        // identical beat Object to every Runtime no matter what it declares
        // (completed_work.demo_single_script_per_runtime_consolidation_20261217); which
        // capabilities a Runtime has decides how it realizes this content, never which
        // content Demo serves it. content.target itself (not a body media node -- a target
        // asset is this beat's own declared icon/brand mark, categorically not narrative
        // content to read inline, completed_work.web_compact_card_thumbnail_row_layout_and_
        // body_image_cap_20261217) is the one representation every Runtime receives
        // identically regardless of spatial_ui; each realizes it its own way (a small fixed
        // icon beside its title on a flat Runtime, a real 3D placement on a spatial one) --
        // that choice is this Runtime's own presentation policy, not Demo's to make for it.
        $target = $beat['target'] ?? null;
        $asset = is_array($target) && ($target['kind'] ?? null) === 'asset'
            ? $this->assetFor((string) ($target['ref'] ?? ''))
            : null;
        if ($asset !== null) {
            $target = ['kind' => 'asset', 'resource_or_object_ref' => (string) $asset['resource']['id']];
        }

        $content = array_filter([
            'narration' => $audio === null ? ($beat['narration'] ?? null) : null,
            'suggested_prompt' => $beat['suggested_prompt'] ?? null,
            'target' => $target,
            'frame' => $beat['frame'] ?? null,
            'position' => $beat['position'] ?? null,
            'animation' => $beat['animation'] ?? null,
            // Every Runtime renders a canonical summary before content.body unconditionally
            // (decision.summary_is_descriptive_not_a_content_excerpt_20261024 -- confirmed in
            // both web.elonn.local's openedObjectBody() and androidxr.elonn.app's
            // SingleObjectBody()): summary is never body's own first node. Back/Next belong
            // above this beat's narration (not below it, where that convention would otherwise
            // always place them), so body places them explicitly, itself, in exactly that order
            // (dev.elonn canonical/object.md, Content body) -- the one way a Service controls
            // its own order without a Runtime ever inferring it. They are grouped side by side,
            // not just adjacent in sequence, via the group node's own `presentation.layout`
            // (dev.elonn canonical/object.md, Content presentation) -- a Runtime that recognizes
            // `layout` renders them in a row; one that does not falls back to its own default
            // and still renders both, in the same order, just not side by side.
            'body' => array_values(array_filter([
                [
                    'node' => 'group',
                    'presentation' => ['layout' => 'row'],
                    'content' => [
                        ['node' => 'action', 'action_id' => $objectId . ':back'],
                        ['node' => 'action', 'action_id' => $objectId . ':next'],
                    ],
                ],
                ['node' => 'paragraph', 'text' => $narrationText],
                $audio['node'] ?? null,
            ], static fn (mixed $value): bool => $value !== null)),
        ], static fn (mixed $value): bool => $value !== null);

        $resourceIds = array_values(array_filter([
            $audio === null ? null : (string) $audio['resource']['id'],
            $asset === null ? null : (string) $asset['resource']['id'],
        ], static fn (?string $value): bool => $value !== null));

        $object = [
            'id' => $objectId,
            'type' => 'demo.presentation',
            'title' => $script['title'],
            'name' => '',
            // The narration text now lives in content.body (above), not summary -- summary
            // would otherwise always render before it (see the comment on 'body' above),
            // defeating the point. content.narration keeps text+language together for
            // whichever Runtime also speaks it aloud, unaffected by this.
            'summary' => '',
            'description' => '',
            'content' => $content,
            'resources' => $resourceIds,
            'actions' => $actions,
        ];

        $placement = [
            'id' => $objectId,
            'type' => 'carry',
            'content' => ['object' => $objectId],
        ];

        return $this->dataset(
            [$object],
            // Nothing to hoist to the Dataset's flat top-level actions registry: $object
            // already carries its own Back/Next nested directly (action.md, Containment), the
            // same ids content.body's own action nodes above reference. A second, hoisted copy
            // here (demo.elonn's own former datasetActions(), since removed) had a different id
            // (the 'action:' . object id . ':' . action id scheme) from the original, so
            // World's withActionsNestedOnTargets() never recognised it as the same Action and
            // folded it back onto the Object's own actions a second time -- a real, live
            // duplicate Back/Next once Composer::withActionsPlacedInBody() started placing
            // every one of an Object's actions in body.
            [],
            [],
            [],
            array_values(array_filter([$audio['resource'] ?? null, $asset['resource'] ?? null])),
            [],
            [
                'service' => 'demo',
                'operation' => (string) ($call['content']['operation'] ?? ''),
                'call_id' => (string) ($call['id'] ?? ''),
                // The beat Object IS this response's whole result (world.elonn's Composer,
                // Composer::navigatedSubject()) -- lets an in-place demo.advance/demo.back
                // dispatch replace the container's displayed content/Actions with this beat's
                // own, generically, the same declared-root_object mechanism any Service can use.
                'root_object' => $objectId,
            ],
            [$placement]
        );
    }

    /**
     * A beat's currently-published narration audio (dev.elonn canonical/audio.md), as a
     * `resource` to add to this Dataset's flat `resources` and a `media`/`behavior.autoplay`
     * body node referencing it -- or null when nothing has (yet) been published for this
     * beat, or Storage cannot currently return it (never breaks the beat response itself;
     * falls back to today's content.narration path exactly like an unpublished beat). The
     * audio bytes are embedded directly as a `data:` URI (resource.md: content "may be
     * represented by retrieval information rather than embedded bytes" -- the converse also
     * holds) because Storage requires first-party service authentication on every route,
     * including content retrieval, so a Runtime cannot fetch a Storage URL directly itself;
     * Demo fetches the bytes from Storage with its own service credential once per request
     * and embeds them, the same way Paint embeds its own preview bytes rather than handing a
     * Runtime a Storage URL it could never use.
     *
     * @return array{resource: array<string, mixed>, node: array<string, mixed>}|null
     */
    private function publishedAudioFor(string $objectId): ?array
    {
        $entry = $this->narrationAudioLedger->get($objectId);
        if ($entry === null) {
            return null;
        }

        try {
            $bytes = $this->storageClient->content($entry['resource_id']);
        } catch (Throwable) {
            return null;
        }

        $resource = [
            'id' => $entry['resource_id'],
            'type' => 'audio',
            // dev.elonn canonical/resource.md, Structure: a human label belongs in
            // content.label, not left absent -- the same convention paint.elonn.local's own
            // resourceObject() already follows ("Drawing preview", "Drawing marks"). Without
            // it every Runtime's generic label-fallback (label -> name -> id) shows this
            // Resource's raw content-addressed id to the member instead.
            'content' => [
                'label' => 'Narration audio',
                'source' => 'data:audio/wav;base64,' . base64_encode($bytes),
            ],
            'actions' => [],
        ];

        $node = [
            'node' => 'media',
            'kind' => 'audio',
            'resource_or_object_ref' => $entry['resource_id'],
            'playback' => 'native',
            'behavior' => ['autoplay' => true],
        ];

        return ['resource' => $resource, 'node' => $node];
    }

    /**
     * A beat's `target.ref` (kind: asset), resolved to a real image Resource. ASSET_PATHS
     * is this Service's own small, explicit namespace of refs it actually knows; an
     * unrecognized ref resolves to null and the beat's target/body are left exactly as they
     * were (never a broken reference). Unlike narration audio, the referenced file
     * (elonn.local/elonn.com's own public design-token asset) is already served directly
     * with no auth gate, so `content.source` is simply that public URL -- no Storage fetch
     * or byte-embedding needed.
     *
     * @return array{resource: array<string, mixed>}|null
     */
    private function assetFor(string $ref): ?array
    {
        $path = self::ASSET_PATHS[$ref] ?? null;
        if ($path === null || $this->elonnBaseUrl === '') {
            return null;
        }

        $resourceId = 'resource:' . $ref;

        $resource = [
            'id' => $resourceId,
            'type' => 'image',
            'content' => [
                'label' => 'Elonn logo',
                'source' => $this->elonnBaseUrl . $path,
            ],
            'actions' => [],
        ];

        return ['resource' => $resource];
    }

    /**
     * @return array<string, mixed>
     */
    private function beatAction(string $id, string $label, string $operation, string $objectId, string $state, string $reason): array
    {
        return [
            'id' => $id,
            'type' => 'advance_demo',
            'label' => $label,
            'operation_invocation' => [
                'service' => 'demo.elonn',
                'operation' => $operation,
                'object_id' => $objectId,
                'payload' => [],
            ],
            'availability' => $reason === '' ? $state : ['state' => $state, 'reason' => $reason],
        ];
    }


    /**
     * Strips a script's own id prefix off a beat Object id to recover the beat's local id
     * (SequenceRepository::positionOf() looks beats up by that local id) -- null when the given
     * Object id does not belong to this script at all.
     */
    private function localBeatId(string $objectId, string $scriptId): ?string
    {
        $prefix = $scriptId . ':';
        if (!str_starts_with($objectId, $prefix)) {
            return null;
        }

        return substr($objectId, strlen($prefix));
    }

    /**
     * Every Call Conductor sends to a Service carries the originating Runtime's declared
     * capabilities, forwarded from the Runtime context's `runtime.capabilities` field. Reading
     * it here is ordinary Service-side domain logic, not a Conductor/World extension.
     *
     * @param array<string, mixed> $call
     * @return array<string, mixed>
     */
    private function callCapabilities(array $call): array
    {
        $context = is_array($call['context'] ?? null) ? $call['context'] : [];
        $runtime = is_array($context['runtime'] ?? null) ? $context['runtime'] : [];

        return is_array($runtime['capabilities'] ?? null) ? $runtime['capabilities'] : [];
    }

    /**
     * @param array<string, mixed> $call
     * @return array<int, array{code:string,class:string,message:string}>
     */
    private function validateDemoCall(array $call): array
    {
        $errors = [];
        if (trim((string) ($call['id'] ?? '')) === '') {
            $errors[] = $this->error('call.id_required', 'Call.id is required.');
        }
        if (!is_array($call['content'] ?? null)) {
            return [
                ...$errors,
                $this->error('call.content_required', 'Call.content is required.'),
            ];
        }
        if (!array_key_exists('context', $call)) {
            $errors[] = $this->error('call.context_required', 'Call.context is required.');
        }

        $content = (array) $call['content'];
        $operation = (string) ($content['operation'] ?? '');
        if (!in_array($operation, ['demo.present', 'demo.present_investor_pitch', 'demo.advance', 'demo.back'], true)) {
            $errors[] = $this->error('demo.unsupported_operation', 'Demo supports operations demo.present, demo.present_investor_pitch, demo.advance, and demo.back.');
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $call
     */
    private function operationFromCall(array $call): string
    {
        return is_array($call['content'] ?? null) ? (string) ($call['content']['operation'] ?? '') : '';
    }

    /**
     * @param array<int, array<string, mixed>> $objects
     * @param array<int, array<string, mixed>> $actions
     * @param array<int, array<string, mixed>> $relationships
     * @param array<int, array<string, mixed>> $collections
     * @param array<int, array<string, mixed>> $resources
     * @param array<int, array<string, mixed>> $errors
     * @param array<string, mixed> $context
     * @param array<int, array<string, mixed>> $placements
     * @return array<string, mixed>
     */
    private function dataset(
        array $objects,
        array $actions,
        array $relationships,
        array $collections,
        array $resources,
        array $errors,
        array $context,
        array $placements = []
    ): array {
        return [
            'id' => 'dataset:service:demo:' . gmdate('YmdHis') . ':' . bin2hex(random_bytes(4)),
            'type' => 'service',
            'scope' => 'full',
            'mode' => 'snapshot',
            'created' => gmdate('c'),
            'objects' => array_values($objects),
            'actions' => array_values($actions),
            'relationships' => array_values($relationships),
            'collections' => array_values($collections),
            'resources' => array_values($resources),
            'placements' => array_values($placements),
            'errors' => array_values($errors),
            'context' => $context,
        ];
    }

    /**
     * @return array{code:string,class:string,message:string}
     */
    private function error(string $code, string $message): array
    {
        return [
            'code' => $code,
            'class' => $this->errorClass($code),
            'message' => $message,
        ];
    }

    private function errorClass(string $code): string
    {
        if (str_starts_with($code, 'call.')) {
            return 'contract';
        }

        return match ($code) {
            'demo.unsupported_operation' => 'unsupported',
            'demo.beat_not_found' => 'processing',
            'demo.service_auth_failed' => 'auth',
            default => 'processing',
        };
    }

    private function allowRuntimeOrigin(): void
    {
        $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
        $allowed = [
            'https://web.elonn.local',
            'https://web.elonn.com',
        ];

        if (in_array($origin, $allowed, true)) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
            header('Access-Control-Allow-Credentials: true');
        }
    }
}
