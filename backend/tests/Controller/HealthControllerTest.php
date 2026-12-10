<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HealthControllerTest extends WebTestCase
{
    public function testHealthReturnsOk(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/health');

        self::assertResponseStatusCodeSame(200);
        self::assertJson($client->getResponse()->getContent() ?: '');
        self::assertSame(
            ['status' => 'ok'],
            json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR)
        );
    }
}
