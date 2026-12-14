<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class JsonApiExceptionTest extends WebTestCase
{
    public function testInternalErrorDoesNotLeakSensitiveDetails(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/_test/internal-error');

        self::assertResponseStatusCodeSame(500);
        $content = $client->getResponse()->getContent() ?: '';
        $body = json_decode($content, true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('Erro interno do servidor.', $body['message']);
        self::assertArrayNotHasKey('trace', $body);
        self::assertArrayNotHasKey('file', $body);
        self::assertArrayNotHasKey('class', $body);
        self::assertStringNotContainsString('internal-path', $content);
        self::assertStringNotContainsString('/var/www/html', $content);
        self::assertStringNotContainsString('APP_SECRET', $content);
        self::assertStringNotContainsString('DATABASE_URL', $content);
        self::assertStringNotContainsString('postgresql://', $content);
        self::assertStringContainsString('no-store', (string) $client->getResponse()->headers->get('Cache-Control'));
        self::assertSame('nosniff', $client->getResponse()->headers->get('X-Content-Type-Options'));
        self::assertSame('DENY', $client->getResponse()->headers->get('X-Frame-Options'));
        self::assertSame('no-referrer', $client->getResponse()->headers->get('Referrer-Policy'));
        self::assertStringContainsString("default-src 'none'", (string) $client->getResponse()->headers->get('Content-Security-Policy'));
        self::assertStringContainsString('camera=()', (string) $client->getResponse()->headers->get('Permissions-Policy'));
    }
}
