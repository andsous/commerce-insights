<?php

declare(strict_types=1);

namespace App\Auth\Security;

use App\Auth\Entity\User;
use App\Auth\Http\NoStore;
use App\Auth\Http\UserResponse;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\InvalidCsrfTokenException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\CsrfTokenBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;

final class JsonLoginAuthenticator extends AbstractAuthenticator
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        #[Autowire(service: 'limiter.auth_login_ip')]
        private readonly RateLimiterFactory $ipLimiter,
        #[Autowire(service: 'limiter.auth_login_email')]
        private readonly RateLimiterFactory $emailLimiter,
    ) {
    }

    public function supports(Request $request): bool
    {
        return $request->isMethod('POST') && '/api/v1/auth/login' === $request->getPathInfo();
    }

    public function authenticate(Request $request): Passport
    {
        try {
            $payload = json_decode($request->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new BadCredentialsException();
        }

        if (!\is_array($payload)) {
            throw new BadCredentialsException();
        }

        $csrf = \is_string($payload['_csrf_token'] ?? null) ? $payload['_csrf_token'] : '';
        if (!$this->csrfTokenManager->isTokenValid(new CsrfToken('authenticate', $csrf))) {
            throw new InvalidCsrfTokenException('Invalid CSRF token.');
        }

        $email = User::normalizeEmail(\is_string($payload['email'] ?? null) ? $payload['email'] : '');
        $password = \is_string($payload['password'] ?? null) ? $payload['password'] : '';

        $remoteAddr = $request->server->get('REMOTE_ADDR');
        $ipKey = \is_string($remoteAddr) && '' !== $remoteAddr ? $remoteAddr : 'unknown';
        $emailKey = '' !== $email ? $email : 'unknown';

        if (!$this->ipLimiter->create($ipKey)->consume()->isAccepted()
            || !$this->emailLimiter->create($emailKey)->consume()->isAccepted()) {
            throw new TooManyLoginAttemptsAuthenticationException();
        }

        $users = $this->entityManager->getRepository(User::class);

        return new Passport(
            new UserBadge($email, static function (string $identifier) use ($users): User {
                $user = $users->findOneBy(['email' => $identifier]);
                if (!$user instanceof User) {
                    throw new UserNotFoundException();
                }

                return $user;
            }),
            new PasswordCredentials($password),
            [
                new CsrfTokenBadge('authenticate', $csrf),
            ],
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): Response
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            throw new \LogicException('Authenticated token must contain an application user.');
        }

        $emailKey = $user->getUserIdentifier();
        $this->emailLimiter->create($emailKey)->reset();

        $session = $request->getSession();
        $session->migrate(true);
        $session->set('_auth_last_activity', time());

        return new JsonResponse(UserResponse::fromUser($user), 200, NoStore::HEADERS);
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        if ($exception instanceof InvalidCsrfTokenException) {
            return new JsonResponse(['message' => 'Token CSRF inválido.'], 403, NoStore::HEADERS);
        }

        if ($exception instanceof TooManyLoginAttemptsAuthenticationException) {
            return new JsonResponse(
                ['message' => 'Muitas tentativas. Tente novamente mais tarde.'],
                429,
                NoStore::HEADERS,
            );
        }

        return new JsonResponse(['message' => 'Credenciais inválidas.'], 401, NoStore::HEADERS);
    }
}
