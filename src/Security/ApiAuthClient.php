<?php

declare(strict_types=1);

namespace App\Security;

/**
 * Same per-Service identity-client pattern every member-facing Service already has
 * (docs.elonn.local, time.elonn.local, messages.elonn.local, social.elonn.local each carry
 * their own copy) -- no shared library on this platform, by established convention. Adds
 * isAdmin(), which the others don't need: Demo's own environment-reset page is gated on
 * current platform-admin status (the same check admin.elonn.local's own opsGate() performs
 * via GET /admin/members), not a Demo-specific allowlist.
 */
final class ApiAuthClient
{
    public function __construct(private string $baseUrl)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    public function ready(): bool
    {
        $response = $this->request('GET', '/health', null);
        return $response['status'] >= 200 && $response['status'] < 300;
    }

    public function loginUrl(string $returnTo): string
    {
        return $this->baseUrl . '/identity/login?return_to=' . rawurlencode($returnTo);
    }

    /**
     * @return array{id: string, email: string, username: string|null, display_name: string|null}|null
     */
    public function identityForToken(string $token): ?array
    {
        $response = $this->request('GET', '/identity/me', $token);
        return $response['status'] === 200 && is_array($response['json'])
            ? $this->identityFromJson($response['json'])
            : null;
    }

    /**
     * Mirrors admin.elonn.local's own opsGate(): a 401/403 from /admin/members means the
     * token's member is not on api.elonn.local's platform-admin allowlist.
     */
    public function isAdmin(string $token): bool
    {
        $response = $this->request('GET', '/admin/members', $token);
        return $response['status'] >= 200 && $response['status'] < 300;
    }

    /**
     * @param array<string, mixed>|null $body
     * @return array{status: int, json: mixed}
     */
    private function request(string $method, string $path, ?string $token): array
    {
        $headers = ['Accept: application/json'];
        if ($token !== null) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers),
                'ignore_errors' => true,
                'timeout' => 5,
            ],
        ]);

        $raw = @file_get_contents($this->baseUrl . $path, false, $context);
        $status = 0;
        foreach ($http_response_header ?? [] as $header) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $header, $matches) === 1) {
                $status = (int) $matches[1];
                break;
            }
        }

        $json = null;
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            $json = $decoded;
        }

        return [
            'status' => $status,
            'json' => $json,
        ];
    }

    /**
     * @param array<string, mixed> $json
     * @return array{id: string, email: string, username: string|null, display_name: string|null}|null
     */
    private function identityFromJson(array $json): ?array
    {
        $id = $json['id'] ?? null;
        $email = $json['email'] ?? null;
        $displayName = $json['display_name'] ?? null;
        $username = $json['username'] ?? null;
        if (!is_string($id) && !is_int($id)) {
            return null;
        }

        if (!is_string($email)) {
            return null;
        }

        return [
            'id' => (string) $id,
            'email' => $email,
            'username' => is_string($username) ? $username : null,
            'display_name' => is_string($displayName) ? $displayName : null,
        ];
    }
}
