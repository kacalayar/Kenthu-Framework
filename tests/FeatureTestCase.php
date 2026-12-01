<?php

declare(strict_types=1);

namespace Tests;

use Kenthu\Core\Application;
use Kenthu\Http\Request;
use Kenthu\Http\Response;
use PHPUnit\Framework\TestCase;

/**
 * Base HTTP feature test helper ($this->get(), $this->post(), assertStatus, assertJson, assertSee).
 */
abstract class FeatureTestCase extends TestCase
{
    protected Application $app;

    /** @var array<string, string> */
    private array $headers = [];
    private ?Response $lastResponse = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app = new Application(dirname(__DIR__));
        $this->headers = [];
    }

    public function withHeader(string $name, string $value): self
    {
        $this->headers[strtolower($name)] = $value;
        return $this;
    }

    public function get(string $path): self
    {
        $this->lastResponse = $this->app->handle(new Request('GET', $path, headers: $this->headers));
        return $this;
    }

    /** @param array<string, mixed> $data */
    public function post(string $path, array $data = []): self
    {
        $this->lastResponse = $this->app->handle(new Request('POST', $path, body: $data, headers: $this->headers));
        return $this;
    }

    public function assertStatus(int $expected): self
    {
        $this->assertNotNull($this->lastResponse);
        $this->assertSame($expected, $this->lastResponse->status);
        return $this;
    }

    /** @param array<string, mixed> $subset */
    public function assertJsonContains(array $subset): self
    {
        $this->assertNotNull($this->lastResponse);
        $decoded = json_decode($this->lastResponse->body, true);
        $this->assertIsArray($decoded);
        foreach ($subset as $k => $v) {
            $this->assertArrayHasKey($k, $decoded);
            $this->assertSame($v, $decoded[$k]);
        }
        return $this;
    }

    public function assertSee(string $text): self
    {
        $this->assertNotNull($this->lastResponse);
        $this->assertStringContainsString($text, $this->lastResponse->body);
        return $this;
    }
}
