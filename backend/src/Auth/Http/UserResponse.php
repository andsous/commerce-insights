<?php

declare(strict_types=1);

namespace App\Auth\Http;

use App\Auth\Entity\User;

final class UserResponse
{
    /**
     * @return array{id: string, name: string, email: string, roles: list<string>}
     */
    public static function fromUser(User $user): array
    {
        $id = $user->getId();
        if (null === $id) {
            throw new \LogicException('Persisted users must have an identifier.');
        }

        return [
            'id' => $id,
            'name' => $user->getName(),
            'email' => $user->getEmail(),
            'roles' => $user->getRoles(),
        ];
    }
}
