<?php

declare(strict_types=1);

namespace App;

use App\Controller\DemoController;
use App\Controller\EnvironmentController;
use App\Controller\HomeController;
use App\Environment\DemoEnvironmentProvisioner;
use App\Environment\DemoEnvironmentSync;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Narration\NarrationAudioLedger;
use App\Security\ApiAuthClient;
use App\Security\OperatorAuthenticator;
use App\Security\ServiceAuthenticator;
use App\Security\SignedRequestVerifier;
use App\Sequence\SequenceRepository;
use App\View\View;

/**
 * Application bootstrap and route wiring for demo.elonn.local.
 */
final class Application
{
    private Router $router;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        private readonly array $config,
        private readonly string $basePath
    ) {
        $this->router = new Router();

        $view = new View($this->basePath);
        $homeController = new HomeController((array) ($this->config['app'] ?? []), $view);
        $demoController = new DemoController(
            new ServiceAuthenticator([
                'admin.elonn' => (string) ($this->config['service_auth']['admin']['token'] ?? ''),
            ], new SignedRequestVerifier((string) ($this->config['service_auth']['conductor_keys_url'] ?? ''))),
            new SequenceRepository(),
            NarrationAudioLedger::fromFile($this->basePath . '/' . (string) ($this->config['narration']['ledger_path'] ?? ''))
        );

        $apiBaseUrl = (string) ($this->config['services']['api_base_url'] ?? '');
        $environmentController = new EnvironmentController(
            new OperatorAuthenticator(new ApiAuthClient($apiBaseUrl)),
            new DemoEnvironmentSync(
                new DemoEnvironmentProvisioner(
                    $apiBaseUrl,
                    (string) ($this->config['services']['social_base_url'] ?? ''),
                    (string) ($this->config['services']['docs_base_url'] ?? '')
                ),
                $this->basePath . '/storage/demo-environment-status.json'
            ),
            $view,
            (string) ($this->config['app']['url'] ?? '')
        );

        $this->router->get('/', static fn (): Response => $homeController->index());
        $this->router->get('/health', [$demoController, 'health']);
        $this->router->get('/descriptor', static fn (): Response => Response::json(ServiceDescriptor::payload()));
        $this->router->get('/metrics', [$demoController, 'metrics']);
        $this->router->get('/administrative-interface', [$demoController, 'administrativeInterface']);
        $this->router->get('/ready', [$demoController, 'ready']);
        $this->router->post('/demo/call', [$demoController, 'call']);
        $this->router->get('/demo/environment', [$environmentController, 'show']);
        $this->router->post('/demo/environment/sync', [$environmentController, 'sync']);
    }

    public function handle(Request $request): void
    {
        $response = $this->router->dispatch($request);
        $response->send();
    }
}
