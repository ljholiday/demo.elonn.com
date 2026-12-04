<?php

declare(strict_types=1);

namespace App\Environment;

/**
 * Idempotently ensures DemoEnvironmentBlueprint's persistent population exists, through each
 * owning Service's own real operations -- never a direct database write for content creation,
 * per the explicit authorization ("Direct DB access permitted for inspection/diagnosis/
 * controlled init/maintenance, not as the default way to create member content").
 *
 * "The demonstration environment should be persistent... Make provisioning idempotent.
 * Running it again should recognize existing demonstration content rather than create
 * duplicates" (explicit instruction): every create below is preceded by a real lookup against
 * the same Service, using whatever list/search operation it already exposes. Nothing here
 * deletes or recreates anything that already exists.
 *
 * Real operations used (confirmed by direct code reading, not guessed):
 * - api.elonn.local: POST /identity/register (public, no auth -- api.elonn.local/public/
 *   index.php:2443-2489; already idempotent server-side, 409 on an existing email), then
 *   POST /identity/login (api.elonn.local/public/index.php:2403) for that member's own token.
 * - social.elonn.local: GET/POST /social/communities, GET/POST /social/events, POST
 *   /social/conversations/{id}/messages, POST /social/events/{id}/rsvp (itself idempotent --
 *   an INSERT ... ON DUPLICATE KEY UPDATE, confirmed in src/Event.php's rsvpEvent()) -- all
 *   member-bearer-token authenticated (requireIdentity(), social.elonn.local/src/Auth.php), no
 *   CSRF on these REST routes. createEvent() (src/Event.php) already mints the event's own
 *   conversation automatically, seeded with whatever `body` the create call sent -- there is
 *   no separate "create conversation" call for an event at all.
 * - time.elonn.local calendar sync already happens automatically as a side effect of event
 *   creation and of RSVP (social.elonn.local/src/TimeSync.php) -- nothing to call directly here.
 * - docs.elonn.local: GET /documents?q=... (member-session HTML list, used only to check for
 *   an existing title) and POST /documents (member-session REST path, needing a session-bound
 *   CSRF token seeded by a prior GET -- handled by fetchCsrfSession()/createDocument() below).
 */
final class DemoEnvironmentProvisioner
{
    /**
     * Demo fixture accounts only -- not a real platform credential, so a fixed value here does
     * not fall under "never copy private keys into repos/config/docs/agent memory" (that rule
     * is about real signing/service keys, not a fabricated test member's own password).
     */
    private const FIXTURE_PASSWORD = 'ElonnDemoFixture!2026';

    public function __construct(
        private readonly string $apiBaseUrl,
        private readonly string $socialBaseUrl,
        private readonly string $docsBaseUrl,
    ) {
    }

    /**
     * @return array{members: array<string,string>, communities: array<string,string>, events: array<string,string>, documents: list<string>, created: list<string>, reused: list<string>, errors: list<string>}
     */
    public function provision(): array
    {
        $memberTokens = [];
        $memberIds = [];
        $created = [];
        $reused = [];
        $errors = [];

        $blueprint = DemoEnvironmentBlueprint::members();
        $allMembers = [['ref' => 'demo_member'] + $blueprint['demo_member']];
        foreach ($blueprint['supporting_members'] as $member) {
            $allMembers[] = ['ref' => $this->refFromEmail($member['email'])] + $member;
        }

        foreach ($allMembers as $member) {
            try {
                $wasNew = $this->registerMember($member['email'], $member['display_name']);
                $token = $this->login($member['email']);
                $memberTokens[$member['ref']] = $token;
                $memberIds[$member['ref']] = $this->identityId($token);
                if ($wasNew) {
                    $created[] = 'member ' . $member['ref'];
                } else {
                    $reused[] = 'member ' . $member['ref'];
                }
            } catch (\RuntimeException $e) {
                $errors[] = 'member ' . $member['ref'] . ': ' . $e->getMessage();
            }
        }

        $communityIds = [];
        foreach (DemoEnvironmentBlueprint::communities() as $community) {
            $creatorToken = $memberTokens[$community['creator_ref']] ?? null;
            if ($creatorToken === null) {
                $errors[] = 'community ' . $community['ref'] . ': creator ' . $community['creator_ref'] . ' has no token';
                continue;
            }
            try {
                $existingId = $this->findCommunityByName($creatorToken, $community['name']);
                if ($existingId !== null) {
                    $communityIds[$community['ref']] = $existingId;
                    $reused[] = 'community ' . $community['ref'];
                    continue;
                }
                $communityIds[$community['ref']] = $this->createCommunity($creatorToken, $community['name'], $community['description']);
                $created[] = 'community ' . $community['ref'];
            } catch (\RuntimeException $e) {
                $errors[] = 'community ' . $community['ref'] . ': ' . $e->getMessage();
            }
        }

        $eventIds = [];
        foreach (DemoEnvironmentBlueprint::events() as $event) {
            $organizerRef = $this->refFromEmail($event['organizer_ref'] . '@' . DemoEnvironmentBlueprint::EMAIL_DOMAIN);
            $organizerToken = $memberTokens[$organizerRef] ?? null;
            $communityId = $communityIds[$event['community_ref']] ?? null;
            if ($organizerToken === null) {
                $errors[] = 'event ' . $event['ref'] . ': organizer ' . $organizerRef . ' has no token';
                continue;
            }

            try {
                $record = $this->findEventByTitle($organizerToken, $event['title']);
                if ($record !== null) {
                    $reused[] = 'event ' . $event['ref'];
                } else {
                    $record = $this->createEvent($organizerToken, $event, $communityId);
                    $created[] = 'event ' . $event['ref'];
                    // Only post the scripted replies the moment the event is first created --
                    // on a later, idempotent run this event already exists, so replaying the
                    // same replies would duplicate them (no per-message idempotency check
                    // exists; see this class's own doc on the three different lifecycles).
                    if (is_string($record['conversation_id'])) {
                        foreach ($event['replies'] as $reply) {
                            $replySenderRef = $this->refFromEmail($reply['sender_ref'] . '@' . DemoEnvironmentBlueprint::EMAIL_DOMAIN);
                            $replyToken = $memberTokens[$replySenderRef] ?? null;
                            if ($replyToken === null) {
                                continue;
                            }
                            try {
                                $this->postMessage($replyToken, $record['conversation_id'], $reply['text']);
                            } catch (\RuntimeException $e) {
                                $errors[] = 'reply ' . $replySenderRef . ' -> ' . $event['ref'] . ': ' . $e->getMessage();
                            }
                        }
                    }
                }

                $eventIds[$event['ref']] = $record['id'];

                // Every supporting member RSVPs -- idempotent server-side (ON DUPLICATE KEY
                // UPDATE), safe to repeat every run. The demo member deliberately does NOT
                // RSVP in advance, so the live run's own RSVP is the member's own first one.
                foreach ($blueprint['supporting_members'] as $supporting) {
                    $supportingRef = $this->refFromEmail($supporting['email']);
                    if ($supportingRef === $organizerRef) {
                        continue;
                    }
                    $supportingToken = $memberTokens[$supportingRef] ?? null;
                    if ($supportingToken === null) {
                        continue;
                    }
                    try {
                        $this->rsvpEvent($supportingToken, $record['id']);
                    } catch (\RuntimeException $e) {
                        $errors[] = 'rsvp ' . $supportingRef . ' -> ' . $event['ref'] . ': ' . $e->getMessage();
                    }
                }
            } catch (\RuntimeException $e) {
                $errors[] = 'event ' . $event['ref'] . ': ' . $e->getMessage();
            }
        }

        $documentIds = [];
        foreach (DemoEnvironmentBlueprint::documents() as $document) {
            $authorRef = $this->refFromEmail($document['author_ref'] . '@' . DemoEnvironmentBlueprint::EMAIL_DOMAIN);
            $authorToken = $memberTokens[$authorRef] ?? null;
            if ($authorToken === null) {
                $errors[] = 'document ' . $document['title'] . ': author ' . $authorRef . ' has no token';
                continue;
            }
            try {
                if ($this->documentExists($authorToken, $document['title'])) {
                    $reused[] = 'document ' . $document['title'];
                    continue;
                }
                $documentIds[] = $this->createDocument($authorToken, $document['title'], $document['body']);
                $created[] = 'document ' . $document['title'];
            } catch (\RuntimeException $e) {
                $errors[] = 'document ' . $document['title'] . ': ' . $e->getMessage();
            }
        }

        return [
            'members' => $memberIds,
            'communities' => $communityIds,
            'events' => $eventIds,
            'documents' => $documentIds,
            'created' => $created,
            'reused' => $reused,
            'errors' => $errors,
        ];
    }

    private function refFromEmail(string $email): string
    {
        $local = explode('@', $email, 2)[0];
        return $local === 'demo.member' ? 'demo_member' : $local;
    }

    /** @return bool true if this call actually created the account, false if it already existed */
    private function registerMember(string $email, string $displayName): bool
    {
        $username = str_replace(['.', '@'], ['_', '_'], explode('@', $email, 2)[0]);
        $response = $this->postJson($this->apiBaseUrl . '/identity/register', [
            'email' => $email,
            'password' => self::FIXTURE_PASSWORD,
            'username' => $username,
            'display_name' => $displayName,
        ], null, [200, 201, 409]);

        return $response['status'] !== 409;
    }

    private function login(string $email): string
    {
        $response = $this->postJson($this->apiBaseUrl . '/identity/login', [
            'identifier' => $email,
            'password' => self::FIXTURE_PASSWORD,
        ], null, [200]);

        $token = $response['json']['token'] ?? null;
        if (!is_string($token) || $token === '') {
            throw new \RuntimeException('login did not return a token');
        }

        return $token;
    }

    private function identityId(string $token): string
    {
        $response = $this->getJson($this->apiBaseUrl . '/identity/me', $token);
        $id = $response['json']['id'] ?? null;
        if (!is_string($id) && !is_int($id)) {
            throw new \RuntimeException('identity lookup did not return an id');
        }

        return (string) $id;
    }

    private function findCommunityByName(string $token, string $name): ?string
    {
        $response = $this->getJson($this->socialBaseUrl . '/social/communities', $token);
        foreach ((array) ($response['json']['communities'] ?? []) as $community) {
            if (($community['name'] ?? null) === $name) {
                return (string) $community['id'];
            }
        }

        return null;
    }

    private function createCommunity(string $token, string $name, string $summary): string
    {
        $response = $this->postJson($this->socialBaseUrl . '/social/communities', [
            'name' => $name,
            'summary' => $summary,
            'visibility' => 'public',
        ], $token, [200, 201]);

        $id = $response['json']['community']['id'] ?? null;
        if (!is_string($id) && !is_int($id)) {
            throw new \RuntimeException('community create did not return community.id');
        }

        return (string) $id;
    }

    /** @return array{id: string, conversation_id: string|null}|null */
    private function findEventByTitle(string $token, string $title): ?array
    {
        $response = $this->getJson($this->socialBaseUrl . '/social/events', $token);
        foreach ((array) ($response['json']['events'] ?? []) as $event) {
            if (($event['title'] ?? null) === $title) {
                return [
                    'id' => (string) $event['id'],
                    'conversation_id' => isset($event['conversation_id']) ? (string) $event['conversation_id'] : null,
                ];
            }
        }

        return null;
    }

    /**
     * @param array<string,mixed> $event
     * @return array{id: string, conversation_id: string|null}
     */
    private function createEvent(string $token, array $event, ?string $communityId): array
    {
        $fields = [
            'title' => $event['title'],
            'body' => $event['initial_message'],
            'location' => $event['location_name'] . ', ' . $event['address'],
        ];
        if ($communityId !== null) {
            $fields['community_id'] = $communityId;
        }

        $response = $this->postJson($this->socialBaseUrl . '/social/events', $fields, $token, [200, 201]);

        $id = $response['json']['event']['id'] ?? null;
        if (!is_string($id) && !is_int($id)) {
            throw new \RuntimeException('event create did not return event.id');
        }

        $conversationId = $response['json']['event']['conversation_id'] ?? null;

        return [
            'id' => (string) $id,
            'conversation_id' => $conversationId !== null ? (string) $conversationId : null,
        ];
    }

    private function rsvpEvent(string $token, string $eventId): void
    {
        $this->postJson($this->socialBaseUrl . '/social/events/' . rawurlencode($eventId) . '/rsvp', [
            'status' => 'active',
        ], $token, [200, 201]);
    }

    private function postMessage(string $token, string $conversationId, string $body): void
    {
        $this->postJson(
            $this->socialBaseUrl . '/social/conversations/' . rawurlencode($conversationId) . '/messages',
            ['body' => $body],
            $token,
            [200, 201]
        );
    }

    /**
     * No JSON search endpoint exists for a member's own documents (docs.elonn.local's only
     * list route, GET /documents, is a server-rendered HTML page) -- `?q=` scopes it to a
     * search, same as a member typing into its own search box; a case-sensitive exact-text
     * match of the title in that page's body is the only honest existence check available
     * without a real API, and is only ever used to decide "skip creating," never to extract
     * data.
     */
    private function documentExists(string $token, string $title): bool
    {
        $response = $this->request('GET', $this->docsBaseUrl . '/documents?q=' . rawurlencode($title), null, $token, null);
        return str_contains($response['body'], htmlspecialchars($title, ENT_QUOTES, 'UTF-8'));
    }

    private function createDocument(string $token, string $title, string $body): string
    {
        $session = $this->fetchCsrfSession($this->docsBaseUrl . '/documents/new', $token);
        $response = $this->postForm($this->docsBaseUrl . '/documents', [
            'title' => $title,
            'body' => $body,
            '_csrf' => $session['csrf'],
        ], $token, $session['cookie'], [200, 201, 302]);

        $id = $response['json']['id'] ?? $response['headers']['location'] ?? null;
        if (!is_string($id)) {
            throw new \RuntimeException('document create did not return an id or redirect');
        }

        return $id;
    }

    /** @return array{csrf: string, cookie: ?string} */
    private function fetchCsrfSession(string $url, string $token): array
    {
        $response = $this->request('GET', $url, null, $token, null);
        $cookie = $this->extractSessionCookie($response['raw_headers']);
        if (preg_match('/name=["\']_csrf["\']\s+value=["\']([^"\']+)["\']/', $response['body'], $matches) !== 1) {
            throw new \RuntimeException('could not find a _csrf token on ' . $url);
        }

        return ['csrf' => $matches[1], 'cookie' => $cookie];
    }

    /** @param array<string,mixed> $payload */
    private function postJson(string $url, array $payload, ?string $token, array $expectStatuses): array
    {
        $response = $this->request('POST', $url, json_encode($payload, JSON_THROW_ON_ERROR), $token, null, 'application/json');
        $this->assertStatus($url, $response['status'], $expectStatuses);

        return $response;
    }

    private function getJson(string $url, string $token): array
    {
        $response = $this->request('GET', $url, null, $token, null);
        $this->assertStatus($url, $response['status'], [200]);

        return $response;
    }

    /** @param array<string,string> $fields */
    private function postForm(string $url, array $fields, string $token, ?string $cookie, array $expectStatuses): array
    {
        $response = $this->request('POST', $url, http_build_query($fields), $token, $cookie, 'application/x-www-form-urlencoded');
        $this->assertStatus($url, $response['status'], $expectStatuses);

        return $response;
    }

    private function assertStatus(string $url, int $status, array $expect): void
    {
        if (!in_array($status, $expect, true)) {
            throw new \RuntimeException($url . ' returned unexpected status ' . $status);
        }
    }

    private function extractSessionCookie(array $rawHeaders): ?string
    {
        foreach ($rawHeaders as $header) {
            if (preg_match('/^Set-Cookie:\s*([^;]+)/i', $header, $matches) === 1) {
                return $matches[1];
            }
        }

        return null;
    }

    /**
     * @return array{status:int, json: mixed, body: string, raw_headers: list<string>, headers: array<string,string>}
     */
    private function request(string $method, string $url, ?string $body, ?string $token, ?string $cookie, ?string $contentType = null): array
    {
        $headers = ['Accept: application/json'];
        if ($token !== null) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }
        if ($cookie !== null) {
            $headers[] = 'Cookie: ' . $cookie;
        }
        if ($contentType !== null) {
            $headers[] = 'Content-Type: ' . $contentType;
        }

        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers),
                'content' => $body ?? '',
                'ignore_errors' => true,
                'timeout' => 10,
            ],
        ]);

        $raw = @file_get_contents($url, false, $context);
        $rawHeaders = $http_response_header ?? [];
        $status = 0;
        $locationHeader = null;
        foreach ($rawHeaders as $header) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $header, $matches) === 1) {
                $status = (int) $matches[1];
            }
            if (preg_match('/^Location:\s*(.+)$/i', $header, $matches) === 1) {
                $locationHeader = trim($matches[1]);
            }
        }

        $bodyText = is_string($raw) ? $raw : '';
        $json = $bodyText !== '' ? json_decode($bodyText, true) : null;

        return [
            'status' => $status,
            'json' => $json,
            'body' => $bodyText,
            'raw_headers' => $rawHeaders,
            'headers' => $locationHeader !== null ? ['location' => $locationHeader] : [],
        ];
    }
}
