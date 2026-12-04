<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Security\ServiceAuthenticator;
use App\Sequence\SequenceRepository;
use Throwable;

final class DemoController
{
    public function __construct(
        private readonly ServiceAuthenticator $serviceAuthenticator,
        private readonly SequenceRepository $sequenceRepository,
    ) {
    }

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

        $sequence = $this->sequenceRepository->guidedWalkthrough();

        return Response::json([
            'component' => 'demo.elonn',
            'component_version' => '1',
            'deployment_id' => '',
            'status' => 'running',
            'health' => [
                'state' => 'healthy',
                'checks' => [
                    ['name' => 'sequence_fixture', 'state' => 'healthy', 'detail' => count((array) $sequence['steps']) . ' steps loaded.'],
                ],
            ],
            'configuration' => [
                'inspectable' => [
                    'sequence_id' => (string) $sequence['id'],
                    'required_capabilities' => $sequence['required_capabilities'],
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
            default => Response::json($this->dataset([], [], [], [], [], [
                $this->error('demo.unsupported_operation', 'Demo supports operation demo.present.'),
            ], ['service' => 'demo', 'operation' => $operation])),
        };
    }

    // -- demo.present ---------------------------------------------------------

    /**
     * @param array<string, mixed> $call
     * @return array<string, mixed>
     */
    private function presentDataset(array $call): array
    {
        $sequence = $this->sequenceRepository->guidedWalkthrough();
        $requiredCapabilities = (array) $sequence['required_capabilities'];

        if (!$this->runtimeHasCapabilities($call, $requiredCapabilities)) {
            return $this->dataset([], [], [], [], [], [
                $this->error(
                    'demo.capability_unavailable',
                    'This demonstration requires Runtime capabilities not declared on this Call: '
                        . implode(', ', $requiredCapabilities) . '.'
                ),
            ], [
                'service' => 'demo',
                'operation' => 'demo.present',
                'call_id' => (string) ($call['id'] ?? ''),
            ]);
        }

        $objectId = (string) $sequence['id'];
        $resourceId = $objectId . ':sequence';

        $object = [
            'id' => $objectId,
            'type' => 'demo.presentation',
            'title' => 'Investor Pitch Walkthrough',
            'name' => '',
            'summary' => 'A guided walkthrough of Elonn on Android XR.',
            'description' => '',
            'content' => [
                'sequence_resource' => $resourceId,
            ],
            'resources' => [['id' => $resourceId]],
            'actions' => ['local' => [], 'inbound' => [], 'outbound' => []],
        ];

        $resource = [
            'id' => $resourceId,
            'type' => 'presentation.sequence',
            'content' => [
                'required_capabilities' => $requiredCapabilities,
                'steps' => $sequence['steps'],
            ],
        ];

        $placement = [
            'id' => $objectId,
            'type' => 'carry',
            'content' => ['object' => $objectId],
        ];

        return $this->dataset([$object], [], [], [], [$resource], [], [
            'service' => 'demo',
            'operation' => 'demo.present',
            'call_id' => (string) ($call['id'] ?? ''),
        ], [$placement]);
    }

    /**
     * conductor.elonn.local's ServicePlanner::serviceContext() forwards the original Runtime
     * context's `runtime` field (including `capabilities`) into every Service invocation --
     * confirmed by direct code read (agents.elonn.com #914). Reading it here is ordinary
     * Service-side domain logic, not a Conductor/World extension.
     *
     * @param array<string, mixed> $call
     * @param list<string> $required
     */
    private function runtimeHasCapabilities(array $call, array $required): bool
    {
        $context = is_array($call['context'] ?? null) ? $call['context'] : [];
        $runtime = is_array($context['runtime'] ?? null) ? $context['runtime'] : [];
        $capabilities = is_array($runtime['capabilities'] ?? null) ? $runtime['capabilities'] : [];

        foreach ($required as $capability) {
            if (($capabilities[$capability] ?? false) !== true) {
                return false;
            }
        }

        return true;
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
        if ($operation !== 'demo.present') {
            $errors[] = $this->error('demo.unsupported_operation', 'Demo supports operation demo.present.');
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
            'demo.capability_unavailable' => 'unsupported',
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
