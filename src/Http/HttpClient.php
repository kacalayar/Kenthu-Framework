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
        private readonly int $timeoutSeconds = 5,
        private readonly bool $blockPrivateIps = false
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

        if ($this->blockPrivateIps) {
            $this->assertPublicHost($url);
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
                'follow_location' => $this->blockPrivateIps ? 0 : 1,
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

    private function assertPublicHost(string $url): void
    {
        $host = trim((string) parse_url($url, PHP_URL_HOST), '[]');
        if ($host === '') {
            throw new RuntimeException("Invalid host in URL: {$url}");
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) !== false
            ? [$host]
            : (gethostbynamel($host) ?: []);

        if ($ips === []) {
            throw new RuntimeException("Unable to resolve host [{$host}].");
        }

        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new RuntimeException("SSRF blocked: private or reserved IP [{$ip}].", 403);
            }
        }
    }
}
