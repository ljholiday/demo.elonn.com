<?php

declare(strict_types=1);

namespace App\Controller;

use App\Environment\DemoEnvironmentSync;
use App\Http\Request;
use App\Http\Response;
use App\Security\OperatorAuthenticator;
use App\View\View;

/**
 * The demo-environment admin page, built into demo.elonn.local itself (not a separate
 * deployable, not admin.elonn.local) -- "I want the reset built into demo. Some day the
 * service will belong to a team and they may not have admin access" (explicit instruction).
 * Gated on current platform-admin status today; a Demo-scoped operator list independent of
 * that is explicitly deferred, not built now.
 *
 * "Sync," not "reset": provisioning is idempotent and additive only (DemoEnvironmentSync's own
 * doc) -- there is no destructive action here to gate any more carefully than an ordinary
 * content-creating POST already is.
 */
final class EnvironmentController
{
    public function __construct(
        private readonly OperatorAuthenticator $operator,
        private readonly DemoEnvironmentSync $sync,
        private readonly View $view,
        private readonly string $appUrl,
    ) {
    }

    public function show(Request $request): Response
    {
        $identity = $this->operator->identity($request);
        if ($identity === null) {
            return Response::redirect($this->operator->loginUrl($this->appUrl . '/demo/environment'));
        }

        return Response::html($this->view->render('environment.php', [
            'identity' => $identity,
            'status' => $this->sync->status(),
            'csrf' => $this->csrf(),
        ]));
    }

    public function sync(Request $request): Response
    {
        $identity = $this->operator->identity($request);
        if ($identity === null) {
            return Response::json([
                'errors' => [[
                    'code' => 'demo.environment_auth_failed',
                    'class' => 'auth',
                    'message' => 'Current platform-admin status is required to provision the demo environment.',
                ]],
            ], 403);
        }

        if (!hash_equals($this->csrf(), (string) $request->input('csrf', ''))) {
            return Response::json([
                'errors' => [[
                    'code' => 'demo.environment_csrf_failed',
                    'class' => 'contract',
                    'message' => 'Invalid or missing CSRF token.',
                ]],
            ], 403);
        }

        $result = $this->sync->run();

        return Response::json([
            'status' => 'ok',
            'result' => $result,
        ]);
    }

    private function csrf(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (!isset($_SESSION['demo_environment_csrf'])) {
            $_SESSION['demo_environment_csrf'] = bin2hex(random_bytes(32));
        }

        return (string) $_SESSION['demo_environment_csrf'];
    }
}
