<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Response;
use App\View\View;

/**
 * Renders the entry point for demo.elonn.local.
 */
final class HomeController
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        private readonly array $config,
        private readonly View $view,
    ) {
    }

    public function index(): Response
    {
        return Response::html($this->view->render('home', [
            'title' => (string) ($this->config['title'] ?? 'Demo'),
            'appUrl' => (string) ($this->config['url'] ?? ''),
            'environment' => (string) ($this->config['environment'] ?? 'production'),
            'routes' => [
                ['method' => 'GET', 'path' => '/health', 'description' => 'Service heartbeat'],
                ['method' => 'GET', 'path' => '/ready', 'description' => 'Readiness check'],
                ['method' => 'POST', 'path' => '/demo/call', 'description' => 'Submit a canonical Demo Call and return a canonical Dataset'],
            ],
        ]));
    }
}
