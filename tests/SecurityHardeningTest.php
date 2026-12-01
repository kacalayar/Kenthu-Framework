<?php

declare(strict_types=1);

namespace Tests;

use Kenthu\Auth\Jwt;
use Kenthu\Core\Application;
use Kenthu\Core\Config;
use Kenthu\Core\ExceptionHandler;
use Kenthu\Database\Connection;
use Kenthu\Http\DebugBarMiddleware;
use Kenthu\Http\HttpClient;
use Kenthu\Http\Request;
use Kenthu\Http\Response;
use Kenthu\Security\Crypt;
use Modules\Telescope\Module as TelescopeModule;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class SecurityHardeningTest extends TestCase
{
    public function testExceptionHandlerHidesDetailsWhenDebugIsFalse(): void
    {
        $handler = new ExceptionHandler(debug: false);
        $secretError = new RuntimeException('SQLSTATE[28000]: secret_db_password');

        $jsonRes = $handler->handle($secretError, new Request('GET', '/api/orders'));
        $this->assertSame(500, $jsonRes->status);
        $this->assertStringNotContainsString('secret_db_password', $jsonRes->body);
        $this->assertStringContainsString('Internal Server Error', $jsonRes->body);

        $htmlRes = $handler->handle($secretError, new Request('GET', '/dashboard'));
        $this->assertSame(500, $htmlRes->status);
        $this->assertStringNotContainsString('secret_db_password', $htmlRes->body);
    }

    public function testJwtRejectsExpiredToken(): void
    {
        $expired = Jwt::encode(['sub' => 'u-1'], 'secret-key', -10);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionCode(401);
        Jwt::decode($expired, 'secret-key');
    }

    public function testDebugBarEscapesXssInRequestPath(): void
    {
        $dir = sys_get_temp_dir() . '/kenthu_xss_' . uniqid();
        mkdir($dir . '/config', 0775, true);
        file_put_contents($dir . '/config/app.php', "<?php return ['debug' => true, 'env' => 'local'];");

        $mw = new DebugBarMiddleware(new Config($dir), new Connection(['driver' => 'sqlite', 'database' => ':memory:']));
        $res = $mw->handle(
            new Request('GET', '/<script>alert(1)</script>'),
            fn () => Response::html('<html><body>ok</body></html>')
        );

        $this->assertStringNotContainsString('<script>alert(1)</script>', $res->body);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $res->body);

        @unlink($dir . '/config/app.php');
        @rmdir($dir . '/config');
        @rmdir($dir);
    }

    public function testTelescopeIsBlockedInProduction(): void
    {
        $dir = sys_get_temp_dir() . '/kenthu_prod_' . uniqid();
        mkdir($dir . '/config', 0775, true);
        file_put_contents($dir . '/config/app.php', "<?php return ['env' => 'production', 'debug' => false];");

        $app = new Application($dir);
        (new TelescopeModule())->register($app);

        $res = $app->handle(new Request('GET', '/telescope'));
        $this->assertSame(403, $res->status);

        @unlink($dir . '/config/app.php');
        @rmdir($dir . '/config');
        @rmdir($dir);
    }

    public function testSecurityHeadersArePresentOnResponses(): void
    {
        $app = new Application(dirname(__DIR__));
        $res = $app->handle(new Request('GET', '/'));

        $this->assertSame('SAMEORIGIN', $res->headers()['X-Frame-Options'] ?? null);
        $this->assertSame('nosniff', $res->headers()['X-Content-Type-Options'] ?? null);
        $this->assertSame('strict-origin-when-cross-origin', $res->headers()['Referrer-Policy'] ?? null);
    }

    public function testHttpClientBlocksPrivateAndMetadataIpsWhenEnabled(): void
    {
        $client = new HttpClient(timeoutSeconds: 2, blockPrivateIps: true);

        foreach (['http://127.0.0.1/admin', 'http://169.254.169.254/latest/meta-data/', 'http://[::1]/', 'file:///etc/passwd'] as $url) {
            try {
                $client->get($url);
                $this->fail("Expected SSRF block for [{$url}].");
            } catch (RuntimeException $e) {
                $this->assertTrue(
                    str_contains($e->getMessage(), 'SSRF blocked') || str_contains($e->getMessage(), 'Invalid HTTP URL')
                );
            }
        }
    }

    public function testJwtAndCryptRejectEmptySecretAndWrongAlgorithm(): void
    {
        $forgedWithEmpty = base64_encode('{"alg":"HS256","typ":"JWT"}') . '.' . base64_encode('{"sub":"1"}') . '.sig';
        try {
            Jwt::decode($forgedWithEmpty, '');
            $this->fail('Expected empty JWT secret rejection.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('empty', $e->getMessage());
        }

        $wrongAlg = rtrim(strtr(base64_encode('{"alg":"none","typ":"JWT"}'), '+/', '-_'), '=')
            . '.' . rtrim(strtr(base64_encode('{"sub":"1"}'), '+/', '-_'), '=');
        $sig = rtrim(strtr(base64_encode(hash_hmac('sha256', $wrongAlg, 'secret', true)), '+/', '-_'), '=');
        try {
            Jwt::decode("{$wrongAlg}.{$sig}", 'secret');
            $this->fail('Expected unsupported JWT algorithm rejection.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('algorithm', $e->getMessage());
        }

        $this->expectException(RuntimeException::class);
        Crypt::decrypt('payload', '');
    }
}
