<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Tests\Support\AuthenticationTestTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AnalyticsControllerTest extends WebTestCase
{
    use AuthenticationTestTrait;

    public function testOverviewEmptyPeriodReturnsZeros(): void
    {
        $client = static::createClient();
        $this->authenticateClient($client);
        $client->request('GET', '/api/v1/analytics/overview', [
            'dateFrom' => '1990-01-01',
            'dateTo' => '1990-01-01',
        ]);

        self::assertResponseStatusCodeSame(200);
        $body = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame(0, $body['purchaseCount']);
        self::assertSame('0.00', $body['totalPurchaseAmount']);
        self::assertSame('0.00', $body['averageProductAmount']);
        self::assertSame(0, $body['totalQuantity']);
        self::assertSame(0, $body['customerCount']);
        self::assertArrayHasKey('totalDiscount', $body);
        self::assertArrayHasKey('averageDiscount', $body);
        self::assertArrayHasKey('totalProductAmount', $body);
        self::assertArrayHasKey('averagePurchaseAmount', $body);
    }

    public function testCustomersContractOmitsSensitiveFields(): void
    {
        $client = static::createClient();
        $this->authenticateClient($client);
        $client->request('GET', '/api/v1/analytics/customers', [
            'dateFrom' => '1990-01-01',
            'dateTo' => '1990-01-01',
        ]);

        self::assertResponseStatusCodeSame(200);
        $body = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame(['data', 'pagination'], array_keys($body));
        self::assertSame(0, $body['pagination']['total']);
        self::assertSame(20, $body['pagination']['limit']);
    }

    public function testInvalidAnalyticsDatesReturn422(): void
    {
        $client = static::createClient();
        $this->authenticateClient($client);
        $client->request('GET', '/api/v1/analytics/overview', [
            'dateFrom' => '2026-06-10',
            'dateTo' => '2026-06-01',
        ]);

        self::assertResponseStatusCodeSame(422);
        $body = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('Os dados informados são inválidos.', $body['message']);
        self::assertContains('dateFrom', array_column($body['violations'], 'field'));
    }

    public function testTimelineWithoutPeriodReturnsDataArray(): void
    {
        $client = static::createClient();
        $this->authenticateClient($client);
        $client->request('GET', '/api/v1/analytics/timeline');

        self::assertResponseStatusCodeSame(200);
        $body = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('data', $body);
        self::assertIsArray($body['data']);
    }

    public function testInvalidLimitReturns422(): void
    {
        $client = static::createClient();
        $this->authenticateClient($client);
        $client->request('GET', '/api/v1/analytics/products', ['limit' => '0']);

        self::assertResponseStatusCodeSame(422);
    }
}
