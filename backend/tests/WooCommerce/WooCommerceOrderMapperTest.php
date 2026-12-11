<?php

declare(strict_types=1);

namespace App\Tests\WooCommerce;

use App\Tests\Support\CpfFactory;
use App\WooCommerce\InvalidWooCommercePayload;
use App\WooCommerce\WooCommerceOrderMapper;
use PHPUnit\Framework\TestCase;

final class WooCommerceOrderMapperTest extends TestCase
{
    public function testMapsEligibleOrderWithMultipleProductsAndDiscount(): void
    {
        $cpf = CpfFactory::valid(529982247);
        $command = (new WooCommerceOrderMapper())->map($this->payload([
            'discount_total' => '10.00',
            'total' => '149.70',
            'meta_data' => [['key' => '_billing_cpf', 'value' => $cpf]],
            'line_items' => [
                ['name' => 'Camiseta Demo', 'quantity' => 1, 'subtotal' => '79.90'],
                ['name' => 'Caneca Demo', 'quantity' => 2, 'subtotal' => '79.80'],
            ],
        ]));

        self::assertSame('WC-42', $command->reference);
        self::assertSame('woocommerce', $command->source);
        self::assertSame('149.70', $command->amount);
        self::assertSame('10.00', $command->discount);
        self::assertSame('2026-12-11T14:30:00+00:00', $command->purchasedAt->format(\DateTimeInterface::ATOM));
        self::assertSame('Bruno Costa', $command->customerName);
        self::assertSame('bruno.costa@example.test', $command->customerEmail);
        self::assertSame($cpf, $command->customerCpf);
        self::assertSame('Pedido de integracao', $command->notes);
        self::assertCount(2, $command->items);
        self::assertSame('Camiseta Demo', $command->items[0]->name);
        self::assertSame(1, $command->items[0]->quantity);
        self::assertSame('79.90', $command->items[0]->unitPrice);
        self::assertSame('Caneca Demo', $command->items[1]->name);
        self::assertSame(2, $command->items[1]->quantity);
        self::assertSame('39.90', $command->items[1]->unitPrice);
    }

    public function testUnitPriceUsesGrossSubtotalBeforeDiscount(): void
    {
        $command = (new WooCommerceOrderMapper())->map($this->payload([
            'discount_total' => '20.00',
            'total' => '59.90',
            'line_items' => [
                ['name' => 'Camiseta Demo', 'quantity' => 1, 'subtotal' => '79.90', 'total' => '59.90'],
            ],
        ]));

        self::assertSame('79.90', $command->items[0]->unitPrice);
        self::assertSame('20.00', $command->discount);
        self::assertSame('59.90', $command->amount);
    }

    public function testRejectsUnitPriceThatCannotBeRepresentedWithTwoDecimals(): void
    {
        $this->expectException(InvalidWooCommercePayload::class);
        (new WooCommerceOrderMapper())->map($this->payload([
            'line_items' => [
                ['name' => 'Item', 'quantity' => 3, 'subtotal' => '10.00'],
            ],
        ]));
    }

    public function testRejectsMissingCpf(): void
    {
        $this->expectException(InvalidWooCommercePayload::class);
        $payload = $this->payload();
        $payload['meta_data'] = [];
        (new WooCommerceOrderMapper())->map($payload);
    }

    public function testRejectsInvalidCpf(): void
    {
        $this->expectException(InvalidWooCommercePayload::class);
        (new WooCommerceOrderMapper())->map($this->payload([
            'meta_data' => [['key' => '_billing_cpf', 'value' => '11111111111']],
        ]));
    }

    public function testRejectsIncompatibleCurrency(): void
    {
        $this->expectException(InvalidWooCommercePayload::class);
        (new WooCommerceOrderMapper())->map($this->payload(['currency' => 'USD']));
    }

    public function testEligibleStatuses(): void
    {
        $mapper = new WooCommerceOrderMapper();
        self::assertTrue($mapper->isEligibleStatus(['status' => 'processing']));
        self::assertTrue($mapper->isEligibleStatus(['status' => 'completed']));
        self::assertFalse($mapper->isEligibleStatus(['status' => 'pending']));
        self::assertFalse($mapper->isEligibleStatus(['status' => 'cancelled']));
        self::assertFalse($mapper->isEligibleStatus(['status' => 'failed']));
        self::assertFalse($mapper->isEligibleStatus(['status' => 'refunded']));
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_replace_recursive([
            'id' => 42,
            'status' => 'processing',
            'currency' => 'BRL',
            'total' => '79.90',
            'discount_total' => '0.00',
            'date_created_gmt' => '2026-12-11T14:30:00',
            'customer_note' => 'Pedido de integracao',
            'billing' => [
                'first_name' => 'Bruno',
                'last_name' => 'Costa',
                'email' => 'bruno.costa@example.test',
            ],
            'meta_data' => [
                ['key' => '_billing_cpf', 'value' => CpfFactory::valid(529982247)],
            ],
            'line_items' => [
                ['name' => 'Camiseta Demo', 'quantity' => 1, 'subtotal' => '79.90'],
            ],
        ], $overrides);
    }
}
