<?php

declare(strict_types=1);

namespace App\Tests\Http;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class ClientIpTest extends TestCase
{
    public function testSpoofedForwardedForIsIgnoredWithoutTrustedProxies(): void
    {
        Request::setTrustedProxies([], 0);

        $request = Request::create('/api/v1/auth/login', 'POST', [], [], [], [
            'REMOTE_ADDR' => '203.0.113.10',
            'HTTP_X_FORWARDED_FOR' => '198.51.100.1, 172.30.30.20',
        ]);

        self::assertSame('203.0.113.10', $request->getClientIp());
        self::assertSame('203.0.113.10', $request->server->get('REMOTE_ADDR'));
    }
}
