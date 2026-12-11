<?php

declare(strict_types=1);

namespace App\Tests\Auth;

use App\Auth\Application\CreateUser;
use App\Auth\Exception\DuplicateUserEmail;
use App\Tests\Persistence\DatabaseTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class CreateUserTest extends DatabaseTestCase
{
    public function testCreatesHashedPasswordAndNormalizedEmail(): void
    {
        $plain = 'twelve-chars-ok';
        $user = $this->createUser()('Ana Souza', '  Ana.Souza@Example.TEST ', $plain);

        self::assertNotNull($user->getId());
        self::assertSame('ana.souza@example.test', $user->getEmail());
        self::assertNotSame($plain, $user->getPassword());
        self::assertStringNotContainsString($plain, $user->getPassword());
        self::assertTrue($this->hasher()->isPasswordValid($user, $plain));
        self::assertContains('ROLE_USER', $user->getRoles());
    }

    public function testDuplicateEmailIsRejected(): void
    {
        $create = $this->createUser();
        $create('Ana Souza', 'dup@example.test', 'twelve-chars-ok');

        $this->expectException(DuplicateUserEmail::class);
        $create('Outra Pessoa', 'DUP@example.test', 'another-long-password');
    }

    public function testShortPasswordIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->createUser()('Ana Souza', 'short@example.test', '12345678901');
    }

    private function createUser(): CreateUser
    {
        $service = static::getContainer()->get(CreateUser::class);
        self::assertInstanceOf(CreateUser::class, $service);

        return $service;
    }

    private function hasher(): UserPasswordHasherInterface
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertInstanceOf(UserPasswordHasherInterface::class, $hasher);

        return $hasher;
    }
}
