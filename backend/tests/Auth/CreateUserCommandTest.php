<?php

declare(strict_types=1);

namespace App\Tests\Auth;

use App\Auth\Entity\User;
use App\Tests\Persistence\DatabaseTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class CreateUserCommandTest extends DatabaseTestCase
{
    public function testInteractiveCreatePersistsHashedPassword(): void
    {
        $email = 'cmd-'.bin2hex(random_bytes(4)).'@example.test';
        $tester = $this->tester();
        $tester->setInputs(['Maria Lima', $email, 'interactive-pass', 'interactive-pass']);
        $status = $tester->execute([], ['interactive' => true]);

        self::assertSame(Command::SUCCESS, $status);
        self::assertStringNotContainsString('interactive-pass', $tester->getDisplay());

        $user = $this->entityManager()->getRepository(User::class)->findOneBy(['email' => $email]);
        self::assertInstanceOf(User::class, $user);
        self::assertTrue($this->hasher()->isPasswordValid($user, 'interactive-pass'));
    }

    public function testDuplicateEmailFailsWithoutLeakingPassword(): void
    {
        $email = 'cmd-dup-'.bin2hex(random_bytes(4)).'@example.test';
        $first = $this->tester();
        $first->setInputs(['Maria Lima', $email, 'interactive-pass', 'interactive-pass']);
        $first->execute([], ['interactive' => true]);

        $second = $this->tester();
        $second->setInputs(['Outra', $email, 'other-password-x', 'other-password-x']);
        $status = $second->execute([], ['interactive' => true]);

        self::assertSame(Command::FAILURE, $status);
        self::assertStringContainsString('Já existe um usuário com este e-mail.', $second->getDisplay());
        self::assertStringNotContainsString('other-password-x', $second->getDisplay());
    }

    public function testNonInteractiveIsRejected(): void
    {
        $tester = $this->tester();
        $status = $tester->execute([], ['interactive' => false]);

        self::assertSame(Command::FAILURE, $status);
        self::assertStringContainsString('interativa', $tester->getDisplay());
    }

    public function testPasswordMismatchIsRejected(): void
    {
        $tester = $this->tester();
        $tester->setInputs(['Maria Lima', 'mismatch@example.test', 'interactive-pass', 'different-pass1']);
        $status = $tester->execute([], ['interactive' => true]);

        self::assertSame(Command::FAILURE, $status);
        self::assertStringContainsString('confirmação da senha não confere', $tester->getDisplay());
    }

    private function tester(): CommandTester
    {
        self::assertNotNull(self::$kernel);
        $application = new Application(self::$kernel);
        $command = $application->find('app:user:create');

        return new CommandTester($command);
    }

    private function hasher(): UserPasswordHasherInterface
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertInstanceOf(UserPasswordHasherInterface::class, $hasher);

        return $hasher;
    }
}
