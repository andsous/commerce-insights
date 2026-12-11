<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Auth\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

trait AuthenticationTestTrait
{
    /**
     * @param list<string> $roles
     */
    protected function persistUser(
        KernelBrowser $client,
        string $email,
        string $password = 'valid-password-12',
        bool $active = true,
        string $name = 'Usuário Teste',
        array $roles = ['ROLE_USER'],
    ): User {
        $container = $client->getContainer();
        $entityManager = $container->get('doctrine.orm.entity_manager');
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $hasher = $container->get(UserPasswordHasherInterface::class);
        self::assertInstanceOf(UserPasswordHasherInterface::class, $hasher);

        $user = new User($name, $email, $roles);
        $user->setPasswordHash($hasher->hashPassword($user, $password));
        if (!$active) {
            $user->deactivate();
        }

        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }

    /**
     * @return array{login: string, logout: string}
     */
    protected function fetchCsrfTokens(KernelBrowser $client): array
    {
        $client->request('GET', '/api/v1/auth/csrf');
        self::assertResponseStatusCodeSame(200);
        $body = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        self::assertIsString($body['login'] ?? null);
        self::assertIsString($body['logout'] ?? null);

        return ['login' => $body['login'], 'logout' => $body['logout']];
    }

    protected function jsonLogin(
        KernelBrowser $client,
        string $email,
        string $password,
        ?string $csrfToken = null,
    ): void {
        $token = $csrfToken ?? $this->fetchCsrfTokens($client)['login'];
        if ('' === (string) $client->getServerParameter('REMOTE_ADDR', '')) {
            $client->setServerParameter('REMOTE_ADDR', sprintf(
                '10.%d.%d.%d',
                random_int(1, 254),
                random_int(0, 255),
                random_int(1, 254),
            ));
        }
        $client->request(
            'POST',
            '/api/v1/auth/login',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([
                'email' => $email,
                'password' => $password,
                '_csrf_token' => $token,
            ], \JSON_THROW_ON_ERROR),
        );
    }

    protected function sessionCookie(KernelBrowser $client): ?Cookie
    {
        return $client->getCookieJar()->get('CISESSID')
            ?? $client->getCookieJar()->get('MOCKSESSID');
    }

    protected function authenticateClient(KernelBrowser $client, ?User $user = null): User
    {
        $user ??= $this->persistUser($client, 'user-'.bin2hex(random_bytes(6)).'@example.test');
        $client->loginUser($user);

        return $user;
    }
}
