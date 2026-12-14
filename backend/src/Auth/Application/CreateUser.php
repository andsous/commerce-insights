<?php

declare(strict_types=1);

namespace App\Auth\Application;

use App\Auth\Entity\User;
use App\Auth\Exception\DuplicateUserEmail;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class CreateUser
{
    public const MIN_PASSWORD_LENGTH = 12;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function __invoke(string $name, string $email, string $plainPassword): User
    {
        $name = trim($name);
        $email = User::normalizeEmail($email);

        if ('' === $name) {
            throw new \InvalidArgumentException('Informe o nome.');
        }

        if ('' === $email || false === filter_var($email, \FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Informe um e-mail válido.');
        }

        if (self::MIN_PASSWORD_LENGTH > mb_strlen($plainPassword, 'UTF-8')) {
            throw new \InvalidArgumentException(sprintf('A senha deve ter no mínimo %d caracteres.', self::MIN_PASSWORD_LENGTH));
        }

        $existing = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
        if ($existing instanceof User) {
            throw new DuplicateUserEmail();
        }

        $user = new User($name, $email);
        $user->setPasswordHash($this->passwordHasher->hashPassword($user, $plainPassword));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }
}
