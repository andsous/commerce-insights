<?php

declare(strict_types=1);

namespace App\Tests\Support;

final class CpfFactory
{
    public static function valid(int $base): string
    {
        $nine = str_pad((string) abs($base % 1_000_000_000), 9, '0', STR_PAD_LEFT);

        if (1 === preg_match('/^(\d)\1{8}$/', $nine)) {
            $nine = '012345678';
        }

        $first = self::checkDigit($nine, 10);
        $second = self::checkDigit($nine.$first, 11);

        return $nine.$first.$second;
    }

    private static function checkDigit(string $digits, int $weightStart): string
    {
        $sum = 0;
        $length = \strlen($digits);

        for ($index = 0; $index < $length; ++$index) {
            $sum += (int) $digits[$index] * ($weightStart - $index);
        }

        return (string) (((10 * $sum) % 11) % 10);
    }
}
