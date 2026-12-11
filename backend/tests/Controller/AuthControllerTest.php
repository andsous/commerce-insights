<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Tests\Support\AuthenticationTestTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AuthControllerTest extends WebTestCase
{
    use AuthenticationTestTrait;

    public function testCsrfReturnsTokensAndStartsSession(): void
    {
        $client = static::createClient();
        $tokens = $this->fetchCsrfTokens($client);
        self::assertNotSame('', $tokens['login']);
        self::assertNotSame('', $tokens['logout']);
        self::assertStringContainsString('no-store', (string) $client->getResponse()->headers->get('Cache-Control'));
        self::assertNotNull($this->sessionCookie($client));
    }

    public function testValidLoginCreatesSessionAndReturnsIdentity(): void
    {
        $client = static::createClient();
        $email = 'login-'.bin2hex(random_bytes(4)).'@example.test';
        $this->persistUser($client, $email, 'valid-password-12', true, 'Ana Souza');
        $this->fetchCsrfTokens($client);
        $before = $this->sessionCookie($client)?->getValue();

        $this->jsonLogin($client, $email, 'valid-password-12');

        self::assertResponseStatusCodeSame(200);
        $body = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame($email, $body['email']);
        self::assertSame('Ana Souza', $body['name']);
        self::assertContains('ROLE_USER', $body['roles']);
        self::assertArrayNotHasKey('password', $body);
        self::assertArrayNotHasKey('passwordHash', $body);
        self::assertArrayNotHasKey('password_hash', $body);
        $after = $this->sessionCookie($client)?->getValue();
        self::assertNotNull($after);
        self::assertNotSame($before, $after);
    }

    public function testInvalidPasswordReturnsGeneric401(): void
    {
        $client = static::createClient();
        $email = 'bad-'.bin2hex(random_bytes(4)).'@example.test';
        $this->persistUser($client, $email);
        $this->jsonLogin($client, $email, 'wrong-password-12');
        self::assertResponseStatusCodeSame(401);
        $body = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('Credenciais inválidas.', $body['message']);
    }

    public function testUnknownEmailReturnsGeneric401(): void
    {
        $client = static::createClient();
        $this->jsonLogin($client, 'missing-'.bin2hex(random_bytes(4)).'@example.test', 'valid-password-12');
        self::assertResponseStatusCodeSame(401);
        $body = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('Credenciais inválidas.', $body['message']);
    }

    public function testInactiveUserCannotLogin(): void
    {
        $client = static::createClient();
        $email = 'inactive-'.bin2hex(random_bytes(4)).'@example.test';
        $this->persistUser($client, $email, 'valid-password-12', false);
        $this->jsonLogin($client, $email, 'valid-password-12');
        self::assertResponseStatusCodeSame(401);
        $body = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('Credenciais inválidas.', $body['message']);
    }

    public function testInvalidCsrfReturns403(): void
    {
        $client = static::createClient();
        $email = 'csrf-'.bin2hex(random_bytes(4)).'@example.test';
        $this->persistUser($client, $email);
        $this->fetchCsrfTokens($client);
        $this->jsonLogin($client, $email, 'valid-password-12', 'invalid-csrf-token');
        self::assertResponseStatusCodeSame(403);
        $body = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('Token CSRF inválido.', $body['message']);
    }

    public function testLoginThrottlingReturns429(): void
    {
        $client = static::createClient();
        $email = 'throttle-'.bin2hex(random_bytes(4)).'@example.test';
        $this->persistUser($client, $email);
        $csrf = $this->fetchCsrfTokens($client)['login'];

        for ($i = 0; $i < 5; ++$i) {
            $this->jsonLogin($client, $email, 'wrong-password-12', $csrf);
            self::assertResponseStatusCodeSame(401);
        }

        $this->jsonLogin($client, $email, 'wrong-password-12', $csrf);
        self::assertResponseStatusCodeSame(429);
        $body = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('Muitas tentativas. Tente novamente mais tarde.', $body['message']);
    }

    public function testMeRequiresAuthentication(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/auth/me');
        self::assertResponseStatusCodeSame(401);
    }

    public function testMeReturnsAuthenticatedUser(): void
    {
        $client = static::createClient();
        $user = $this->authenticateClient($client);
        $client->request('GET', '/api/v1/auth/me');
        self::assertResponseStatusCodeSame(200);
        $body = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame($user->getEmail(), $body['email']);
        self::assertArrayNotHasKey('password_hash', $body);
        self::assertStringContainsString('no-store', (string) $client->getResponse()->headers->get('Cache-Control'));
    }

    public function testLogoutInvalidatesSession(): void
    {
        $client = static::createClient();
        $email = 'logout-'.bin2hex(random_bytes(4)).'@example.test';
        $this->persistUser($client, $email);
        $this->jsonLogin($client, $email, 'valid-password-12');
        self::assertResponseStatusCodeSame(200);
        $logoutToken = $this->fetchCsrfTokens($client)['logout'];

        $client->request(
            'POST',
            '/api/v1/auth/logout',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode(['_csrf_token' => $logoutToken], \JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(204);

        $client->request('GET', '/api/v1/auth/me');
        self::assertResponseStatusCodeSame(401);
        $client->request('GET', '/api/v1/purchases');
        self::assertResponseStatusCodeSame(401);
    }

    public function testLogoutWithoutCsrfReturns403(): void
    {
        $client = static::createClient();
        $user = $this->authenticateClient($client);
        self::assertNotNull($user->getId());
        $client->request('POST', '/api/v1/auth/logout', server: ['CONTENT_TYPE' => 'application/json'], content: '{}');
        self::assertResponseStatusCodeSame(403);
    }

    public function testIdleSessionExpires(): void
    {
        $client = static::createClient();
        $this->authenticateClient($client);
        $client->disableReboot();
        $client->request('GET', '/api/v1/auth/me');
        self::assertResponseStatusCodeSame(200);

        $session = $client->getRequest()->getSession();
        $session->set('_auth_last_activity', time() - 3600);
        $session->save();

        $client->request('GET', '/api/v1/auth/me');
        self::assertResponseStatusCodeSame(401);
    }

    public function testInactiveUserLosesAccessAfterRefresh(): void
    {
        $client = static::createClient();
        $user = $this->authenticateClient($client);
        $client->disableReboot();
        $client->request('GET', '/api/v1/auth/me');
        self::assertResponseStatusCodeSame(200);

        $user->deactivate();
        $client->getContainer()->get('doctrine.orm.entity_manager')->flush();

        $client->request('GET', '/api/v1/auth/me');
        self::assertResponseStatusCodeSame(401);
    }
}
