<?php

declare(strict_types=1);

namespace App\Purchase\Http;

final class CpfMask
{
    public static function mask(string $cpf): string
    {
        $digits = preg_replace('/\D+/', '', $cpf) ?? '';

        if (11 !== \strlen($digits)) {
            return '***.***.***-**';
        }

        return substr($digits, 0, 3).'.***.***-'.substr($digits, 9, 2);
    }
}
