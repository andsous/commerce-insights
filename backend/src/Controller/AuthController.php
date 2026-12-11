<?php

declare(strict_types=1);

namespace App\Controller;

use App\Auth\Entity\User;
use App\Auth\Http\NoStore;
use App\Auth\Http\UserResponse;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class AuthController
{
    public function __construct(
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly TokenStorageInterface $tokenStorage,
    ) {
    }

    #[Route('/api/v1/auth/csrf', name: 'api_auth_csrf', methods: ['GET'])]
    public function csrf(Request $request): JsonResponse
    {
        $request->getSession()->start();

        return new JsonResponse([
            'login' => $this->csrfTokenManager->getToken('authenticate')->getValue(),
            'logout' => $this->csrfTokenManager->getToken('logout')->getValue(),
        ], 200, NoStore::HEADERS);
    }

    #[Route('/api/v1/auth/login', name: 'api_auth_login', methods: ['POST'])]
    public function login(): never
    {
        throw new \LogicException('Handled by JsonLoginAuthenticator.');
    }

    #[Route('/api/v1/auth/me', name: 'api_auth_me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        $user = $this->tokenStorage->getToken()?->getUser();
        if (!$user instanceof User) {
            return new JsonResponse(['message' => 'Não autorizado.'], 401, NoStore::HEADERS);
        }

        return new JsonResponse(UserResponse::fromUser($user), 200, NoStore::HEADERS);
    }

    #[Route('/api/v1/auth/logout', name: 'api_auth_logout', methods: ['POST'])]
    public function logout(Request $request): Response
    {
        try {
            $payload = json_decode($request->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $payload = [];
        }

        $csrf = \is_array($payload) && \is_string($payload['_csrf_token'] ?? null)
            ? $payload['_csrf_token']
            : '';

        if (!$this->csrfTokenManager->isTokenValid(new CsrfToken('logout', $csrf))) {
            return new JsonResponse(['message' => 'Token CSRF inválido.'], 403, NoStore::HEADERS);
        }

        $user = $this->tokenStorage->getToken()?->getUser();
        if (!$user instanceof User) {
            return new JsonResponse(['message' => 'Não autorizado.'], 401, NoStore::HEADERS);
        }

        $cookieName = $request->getSession()->getName();
        $this->tokenStorage->setToken(null);
        $request->getSession()->invalidate();

        $response = new JsonResponse(null, 204, NoStore::HEADERS);
        $response->headers->clearCookie(
            $cookieName,
            '/',
            null,
            $request->isSecure(),
            true,
            Cookie::SAMESITE_LAX,
        );

        return $response;
    }
}
