<?php

declare(strict_types=1);

namespace App\Tests\Demo;

use App\Customer\Entity\Customer;
use App\Demo\DemoPurchaseFactory;
use App\Purchase\Application\CreatePurchaseCommand;
use PHPUnit\Framework\TestCase;

final class DemoPurchaseFactoryTest extends TestCase
{
    public function testGeneratesDeterministicRealisticDataset(): void
    {
        $asOf = new \DateTimeImmutable('2026-12-11 00:00:00', new \DateTimeZone('America/Sao_Paulo'));
        $first = DemoPurchaseFactory::commands($asOf);
        $second = DemoPurchaseFactory::commands($asOf);

        self::assertCount(DemoPurchaseFactory::PURCHASE_COUNT, $first);
        self::assertSame($this->signatures($first), $this->signatures($second));
        self::assertSame('DEMO-000001', $first[0]->reference);
        self::assertSame('DEMO-000200', $first[199]->reference);
        self::assertCount(DemoPurchaseFactory::CUSTOMER_COUNT, array_unique(array_map(
            static fn (CreatePurchaseCommand $command): string => $command->customerCpf,
            $first,
        )));
        self::assertCount(DemoPurchaseFactory::PRODUCT_COUNT, array_unique($this->productNames($first)));

        $emails = array_unique(array_map(
            static fn (CreatePurchaseCommand $command): string => $command->customerEmail,
            $first,
        ));
        self::assertCount(DemoPurchaseFactory::CUSTOMER_COUNT, $emails);

        foreach ($emails as $email) {
            self::assertStringEndsWith('@example.com', $email);
        }

        $withDiscount = 0;
        $withNotes = 0;
        $zone = new \DateTimeZone('America/Sao_Paulo');
        $windowStart = $asOf->setTime(0, 0, 0)->modify(sprintf('-%d days', DemoPurchaseFactory::HISTORY_DAYS - 1));
        $windowEnd = $asOf->setTime(23, 59, 59);

        foreach ($first as $command) {
            self::assertTrue(Customer::isValidCpf($command->customerCpf));
            self::assertSame('api', $command->source);
            self::assertNotSame('woocommerce', $command->source);
            self::assertGreaterThanOrEqual(1, \count($command->items));
            $this->assertMoneyConsistency($command);

            $local = $command->purchasedAt->setTimezone($zone);
            self::assertGreaterThanOrEqual($windowStart, $local);
            self::assertLessThanOrEqual($windowEnd, $local);

            if ('0.00' !== $command->discount) {
                ++$withDiscount;
            }

            if (null !== $command->notes && '' !== $command->notes) {
                ++$withNotes;
            }
        }

        self::assertGreaterThan(0, $withDiscount);
        self::assertLessThan(DemoPurchaseFactory::PURCHASE_COUNT, $withDiscount);
        self::assertGreaterThan(0, $withNotes);
        self::assertTrue($this->hasRecentMovement($first, $asOf));
    }

    public function testHonorsConfigurableReferenceDate(): void
    {
        $asOf = new \DateTimeImmutable('2026-06-01 00:00:00', new \DateTimeZone('America/Sao_Paulo'));
        $commands = DemoPurchaseFactory::commands($asOf);
        $dates = array_map(
            static fn (CreatePurchaseCommand $command): string => $command->purchasedAt
                ->setTimezone(new \DateTimeZone('America/Sao_Paulo'))
                ->format('Y-m-d'),
            $commands,
        );

        self::assertContains('2026-06-01', $dates);
        self::assertContains('2026-03-04', $dates);
        foreach ($dates as $date) {
            self::assertGreaterThanOrEqual('2026-03-04', $date);
            self::assertLessThanOrEqual('2026-06-01', $date);
        }
    }

    /**
     * @param list<CreatePurchaseCommand> $commands
     *
     * @return list<string>
     */
    private function signatures(array $commands): array
    {
        return array_map(
            static fn (CreatePurchaseCommand $command): string => serialize([
                $command->reference,
                $command->amount,
                $command->discount,
                $command->purchasedAt->format(\DateTimeInterface::ATOM),
                $command->customerCpf,
                $command->customerEmail,
                $command->notes,
                $command->source,
            ]),
            $commands,
        );
    }

    /**
     * @param list<CreatePurchaseCommand> $commands
     *
     * @return list<string>
     */
    private function productNames(array $commands): array
    {
        $names = [];

        foreach ($commands as $command) {
            foreach ($command->items as $item) {
                $names[] = $item->name;
            }
        }

        return $names;
    }

    private function assertMoneyConsistency(CreatePurchaseCommand $command): void
    {
        $gross = '0.00';

        foreach ($command->items as $item) {
            self::assertGreaterThan(0, $item->quantity);
            self::assertMatchesRegularExpression('/^(?:0|[1-9]\d{0,11})(?:\.\d{1,2})?$/', $item->unitPrice);
            /** @var numeric-string $unitPrice */
            $unitPrice = $item->unitPrice;
            $gross = bcadd($gross, bcmul($unitPrice, (string) $item->quantity, 2), 2);
        }

        self::assertMatchesRegularExpression('/^(?:0|[1-9]\d{0,11})(?:\.\d{1,2})?$/', $command->amount);
        self::assertMatchesRegularExpression('/^(?:0|[1-9]\d{0,11})(?:\.\d{1,2})?$/', $command->discount);
        /** @var numeric-string $amount */
        $amount = $command->amount;
        /** @var numeric-string $discount */
        $discount = $command->discount;
        self::assertSame($gross, bcadd($amount, $discount, 2));
        self::assertLessThanOrEqual(0, bccomp($discount, $gross, 2));
    }

    /**
     * @param list<CreatePurchaseCommand> $commands
     */
    private function hasRecentMovement(array $commands, \DateTimeImmutable $asOf): bool
    {
        $limit = $asOf->setTime(0, 0, 0)->modify('-13 days');

        foreach ($commands as $command) {
            $local = $command->purchasedAt->setTimezone(new \DateTimeZone('America/Sao_Paulo'));

            if ($local >= $limit) {
                return true;
            }
        }

        return false;
    }
}
