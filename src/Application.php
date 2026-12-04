<?php

declare(strict_types=1);

namespace App;

use App\Controller\DemoController;
use App\Controller\HomeController;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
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
            new SequenceRepository()
        );

        $this->router->get('/', static fn (): Response => $homeController->index());
        $this->router->get('/health', [$demoController, 'health']);
        $this->router->get('/descriptor', static fn (): Response => Response::json(ServiceDescriptor::payload()));
        $this->router->get('/metrics', [$demoController, 'metrics']);
        $this->router->get('/administrative-interface', [$demoController, 'administrativeInterface']);
        $this->router->get('/ready', [$demoController, 'ready']);
        $this->router->post('/demo/call', [$demoController, 'call']);
    }

    public function handle(Request $request): void
    {
        $response = $this->router->dispatch($request);
        $response->send();
    }
}
