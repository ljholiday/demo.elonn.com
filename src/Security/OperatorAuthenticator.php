<?php

declare(strict_types=1);

namespace App\Security;

use App\Http\Request;

/**
 * Gates Demo's own environment-reset page on current platform-admin status -- not a
 * Demo-specific allowlist. "If a member is in the admin email list, they have access to
 * demo" (explicit instruction): this reuses the same identity+admin check
 * admin.elonn.local's own opsGate() performs (GET /identity/me, then GET /admin/members),
 * just performed directly by demo.elonn.local itself, so a future Demo-owning team needs
 * nothing admin.elonn.local-specific to reach it -- only reuses the already-shared platform
 * login (api.elonn.local), the same way docs.elonn.local/time.elonn.local/social.elonn.local
 * already do for their own member-facing pages.
 *
 * A Demo-scoped operator list, independent of platform-admin status, is explicitly deferred
 * (not built now) per the approved plan.
 */
final class OperatorAuthenticator
{
    public function __construct(private readonly ApiAuthClient $api)
    {
    }

    /**
     * @return array{id: string, email: string, username: string|null, display_name: string|null}|null
     */
    public function identity(Request $request): ?array
    {
        $token = $this->token($request);
        if ($token === null) {
            return null;
        }

        $identity = $this->api->identityForToken($token);
        if ($identity === null) {
            return null;
        }

        return $this->api->isAdmin($token) ? $identity : null;
    }

    public function loginUrl(string $returnTo): string
    {
        return $this->api->loginUrl($returnTo);
    }

    private function token(Request $request): ?string
    {
        $header = $request->header('authorization');
        if (str_starts_with($header, 'Bearer ')) {
            $token = trim(substr($header, 7));
            if ($token !== '') {
                return $token;
            }
        }

        $cookie = $_COOKIE['elonn_api_token'] ?? null;
        return is_string($cookie) && $cookie !== '' ? $cookie : null;
    }
}
