<?php

declare(strict_types=1);

namespace App\Storage;

use App\Security\ServiceIdentity;

/**
 * Talks to the Storage Resource API on Demo's behalf (dev.elonn canonical/audio.md) --
 * mirrors paint.elonn.local's own StorageClient exactly (per-Service identity-client
 * pattern, no shared library on this platform, by established convention). `create()`
 * publishes generated narration; `content()` reads it back at request time so a Runtime can
 * be served real bytes without ever needing its own Storage credential. Narration audio is
 * never replaced in place (`resource.md`, Characteristics -- a Resource identifier is never
 * reused for different content), so Demo has no caller for replace/metadata/delete.
 */
final class StorageClient
{
    public function __construct(
        private readonly string $resourceUrl,
        private readonly ServiceIdentity $identity,
        private readonly int $timeoutSeconds,
    ) {
    }

    /** @return array<string, mixed> */
    public function create(string $mediaType, string $bytes): array
    {
        $headers = array_merge($this->identity->headers(), [
            'Accept: application/json',
            'Content-Type: ' . $mediaType,
        ]);

        $response = $this->request('POST', $this->resourceUrl, $headers, $bytes);
        if ($response['status'] < 200 || $response['status'] >= 300) {
            if ($response['status'] === 401) {
                throw new StorageClientException(
                    'demo.storage_service_auth_failed',
                    'dependency',
                    'Storage rejected Demo service authentication.',
                    503
                );
            }

            throw new StorageClientException(
                'demo.storage_resource_create_failed',
                'dependency',
                $this->messageFromBody($response['body'], 'Storage could not create the Resource.'),
                503
            );
        }

        $decoded = json_decode($response['body'], true);
        $resource = is_array($decoded) && is_array($decoded['resource'] ?? null) ? $decoded['resource'] : null;
        if ($resource === null || !$this->validResourceId((string) ($resource['id'] ?? ''))) {
            throw new StorageClientException(
                'demo.storage_invalid_response',
                'dependency',
                'Storage did not return a valid Resource.',
                503
            );
        }

        return $resource;
    }

    public function content(string $resourceId): string
    {
        if (!$this->validResourceId($resourceId)) {
            throw new StorageClientException(
                'demo.storage_resource_invalid',
                'dependency',
                'The ledger references an invalid Resource id.',
                503
            );
        }

        $response = $this->request(
            'GET',
            $this->resourceUrl . '/' . rawurlencode($resourceId) . '/content',
            array_merge($this->identity->headers(), ['Accept: audio/wav']),
            ''
        );

        if ($response['status'] < 200 || $response['status'] >= 300) {
            if ($response['status'] === 401) {
                throw new StorageClientException(
                    'demo.storage_service_auth_failed',
                    'dependency',
                    'Storage rejected Demo service authentication.',
                    503
                );
            }

            throw new StorageClientException(
                'demo.storage_resource_content_failed',
                'dependency',
                $this->messageFromBody($response['body'], 'Storage could not retrieve the Resource.'),
                503
            );
        }

        return $response['body'];
    }

    /**
     * @param array<int, string> $headers
     * @return array{status:int,body:string}
     */
    private function request(string $method, string $url, array $headers, string $body): array
    {
        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers),
                'content' => $body,
                'timeout' => $this->timeoutSeconds,
                'ignore_errors' => true,
            ],
        ]);

        $responseBody = @file_get_contents($url, false, $context);
        if ($responseBody === false) {
            throw new StorageClientException(
                'demo.storage_unavailable',
                'dependency',
                'Storage endpoint is unavailable.',
                503
            );
        }

        return [
            'status' => $this->statusFromHeaders($http_response_header ?? []),
            'body' => $responseBody,
        ];
    }

    /** @param array<int, string> $headers */
    private function statusFromHeaders(array $headers): int
    {
        foreach ($headers as $header) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $header, $matches) === 1) {
                return (int) $matches[1];
            }
        }

        return 0;
    }

    private function messageFromBody(string $body, string $fallback): string
    {
        $decoded = json_decode($body, true);
        if (is_array($decoded)) {
            $error = $decoded['error'] ?? null;
            if (is_string($error) && trim($error) !== '') {
                return trim($error);
            }

            $errors = $decoded['errors'] ?? null;
            if (is_array($errors) && is_array($errors[0] ?? null)) {
                $message = $errors[0]['message'] ?? null;
                if (is_string($message) && trim($message) !== '') {
                    return trim($message);
                }
            }
        }

        return $fallback;
    }

    private function validResourceId(string $id): bool
    {
        return preg_match('/^resource:[a-f0-9]{32}$/', $id) === 1
            || preg_match('/^storage\.elonn:sha256:[a-f0-9]{64}$/', $id) === 1;
    }
}
