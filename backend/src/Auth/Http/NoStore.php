<?php

declare(strict_types=1);

namespace App\Auth\Http;

final class NoStore
{
    public const HEADERS = ['Cache-Control' => 'no-store'];
}
