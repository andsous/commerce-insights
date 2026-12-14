<?php

declare(strict_types=1);

namespace App\Auth\Exception;

final class DuplicateUserEmail extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Já existe um usuário com este e-mail.');
    }
}
