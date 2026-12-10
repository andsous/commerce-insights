<?php

declare(strict_types=1);

namespace App\Tests\Customer;

use App\Customer\Entity\Customer;
use PHPUnit\Framework\TestCase;

final class CustomerCpfTest extends TestCase
{
    public function testAcceptsValidCpfsWithAndWithoutMask(): void
    {
        self::assertTrue(Customer::isValidCpf('529.982.247-25'));
        self::assertTrue(Customer::isValidCpf('52998224725'));
    }

    public function testRejectsInvalidCheckDigitsRepeatedAndShortValues(): void
    {
        self::assertFalse(Customer::isValidCpf('123.456.789-01'));
        self::assertFalse(Customer::isValidCpf('11111111111'));
        self::assertFalse(Customer::isValidCpf('123'));
        self::assertFalse(Customer::isValidCpf(''));
    }
}
