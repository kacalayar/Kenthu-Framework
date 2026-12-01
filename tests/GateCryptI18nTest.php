<?php

declare(strict_types=1);

namespace Tests;

use Kenthu\Core\Translator;
use Kenthu\Http\SignedUrl;
use Kenthu\Security\Crypt;
use Kenthu\Security\Gate;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class GateCryptI18nTest extends TestCase
{
    public function testGateAllowsAndAuthorize(): void
    {
        $gate = new Gate();
        $gate->define('edit-post', fn (array $user, array $post): bool => $user['id'] === $post['user_id']);

        $this->assertTrue($gate->allows('edit-post', ['id' => 1], ['user_id' => 1]));
        $this->assertTrue($gate->denies('edit-post', ['id' => 2], ['user_id' => 1]));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionCode(403);
        $gate->authorize('edit-post', ['id' => 2], ['user_id' => 1]);
    }

    public function testCryptEncryptDecryptAndTamperDetection(): void
    {
        $cipher = Crypt::encrypt('top-secret', 'app-key-123');
        $this->assertSame('top-secret', Crypt::decrypt($cipher, 'app-key-123'));

        $this->expectException(RuntimeException::class);
        Crypt::decrypt($cipher, 'wrong-key');
    }

    public function testSignedUrlSignAndVerify(): void
    {
        $signed = SignedUrl::sign('https://kenthu.test/verify?user=7', 'secret', 60);
        $this->assertTrue(SignedUrl::verify($signed, 'secret'));
        $this->assertFalse(SignedUrl::verify($signed . 'x', 'secret'));

        $expired = SignedUrl::sign('https://kenthu.test/verify?user=7', 'secret', -10);
        $this->assertFalse(SignedUrl::verify($expired, 'secret'));
    }

    public function testTranslatorAndHelper(): void
    {
        $t = new Translator(dirname(__DIR__) . '/lang', 'id', 'en');
        $this->assertSame('Selamat datang di Kenthu', $t->get('messages.welcome', ['name' => 'Kenthu']));

        $t->setLocale('en');
        $this->assertSame('Welcome to Kenthu', __('messages.welcome', ['name' => 'Kenthu'], $t));
    }
}
