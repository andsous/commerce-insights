<?php

declare(strict_types=1);

namespace App\Auth\Security;

use App\Auth\Entity\User;
use App\Auth\Http\NoStore;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class SessionIdleSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly TokenStorageInterface $tokenStorage,
        #[Autowire('%auth.session_idle_seconds%')]
        private readonly int $idleSeconds,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['onKernelRequest', 7]];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $token = $this->tokenStorage->getToken();
        $user = $token?->getUser();
        if (!$user instanceof User) {
            return;
        }

        $request = $event->getRequest();
        if (!$request->hasSession()) {
            return;
        }

        $session = $request->getSession();
        $now = time();
        $last = $session->get('_auth_last_activity');

        if (\is_int($last) && ($now - $last) > $this->idleSeconds) {
            $this->tokenStorage->setToken(null);
            $session->invalidate();
            $event->setResponse(new JsonResponse(['message' => 'Não autorizado.'], 401, NoStore::HEADERS));

            return;
        }

        $session->set('_auth_last_activity', $now);
    }
}
