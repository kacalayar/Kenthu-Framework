<?php

declare(strict_types=1);

namespace Kenthu\Http;

use RuntimeException;

/**
 * Lightweight HTTP Client for microservice-to-microservice calls using PHP streams.
 */
final class HttpClient
{
    public function __construct(
        private readonly int $timeoutSeconds = 5
    ) {
    }

    /**
     * @param array<string, string> $headers
     * @return array{status: int, body: string, json: mixed}
     */
    public function get(string $url, array $headers = []): array
    {
        return $this->request('GET', $url, null, $headers);
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, string> $headers
     * @return array{status: int, body: string, json: mixed}
     */
    public function post(string $url, array $payload = [], array $headers = []): array
    {
        return $this->request('POST', $url, $payload, $headers);
    }

    /**
     * @param array<string, mixed>|null $payload
     * @param array<string, string> $headers
     * @return array{status: int, body: string, json: mixed}
     */
    public function request(string $method, string $url, ?array $payload = null, array $headers = []): array
    {
        if (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url)) {
            throw new RuntimeException("Invalid HTTP URL: {$url}");
        }

        $headerLines = ['Accept: application/json'];
        $body = '';

        if ($payload !== null) {
            $body = json_encode($payload, JSON_THROW_ON_ERROR);
            $headerLines[] = 'Content-Type: application/json';
        }

        foreach ($headers as $k => $v) {
            $headerLines[] = "{$k}: {$v}";
        }

        $ctx = stream_context_create([
            'http' => [
                'method' => strtoupper($method),
                'header' => implode("\r\n", $headerLines),
                'content' => $body,
                'timeout' => $this->timeoutSeconds,
                'ignore_errors' => true,
            ],
        ]);

        $responseBody = @file_get_contents($url, false, $ctx);
        if ($responseBody === false) {
            throw new RuntimeException("HTTP request failed for [{$method} {$url}].");
        }

        $status = 200;
        if (isset($http_response_header[0]) && preg_match('#HTTP/\S+\s+(\d{3})#', $http_response_header[0], $m)) {
            $status = (int) $m[1];
        }

        $decoded = json_decode($responseBody, true);

        return [
            'status' => $status,
            'body' => $responseBody,
            'json' => json_last_error() === JSON_ERROR_NONE ? $decoded : null,
        ];
    }
}
