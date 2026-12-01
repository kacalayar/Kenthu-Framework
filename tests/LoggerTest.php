<?php

declare(strict_types=1);

namespace Tests;

use Kenthu\Core\Logger;
use PHPUnit\Framework\TestCase;

final class LoggerTest extends TestCase
{
    public function testWritesStructuredJsonLog(): void
    {
        $logFile = sys_get_temp_dir() . '/kenthu_test_' . uniqid() . '.log';
        $logger = new Logger($logFile);

        $logger->info('service.started', ['port' => 8000]);

        $content = file_get_contents($logFile);
        @unlink($logFile);

        $this->assertIsString($content);
        $decoded = json_decode(trim($content), true);
        $this->assertSame('INFO', $decoded['level']);
        $this->assertSame('service.started', $decoded['message']);
        $this->assertSame(8000, $decoded['context']['port']);
    }
}
