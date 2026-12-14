<?php

declare(strict_types=1);

namespace App\Http;

use App\Auth\Http\NoStore;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

final class JsonApiExceptionSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => ['onKernelException', -16]];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api/')) {
            return;
        }

        $exception = $event->getThrowable();
        $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 500;
        $existing = $event->getResponse();

        if ($status < 500 && $existing instanceof JsonResponse) {
            return;
        }

        $event->setResponse(new JsonResponse(
            ['message' => self::message($status)],
            $status,
            [...NoStore::HEADERS, ...SecurityHeaders::LIST],
        ));
    }

    private static function message(int $status): string
    {
        return match ($status) {
            401 => 'Não autorizado.',
            403 => 'Acesso negado.',
            404 => 'Recurso não encontrado.',
            405 => 'Método não permitido.',
            429 => 'Muitas tentativas. Tente novamente mais tarde.',
            default => $status >= 500 ? 'Erro interno do servidor.' : 'Requisição inválida.',
        };
    }
}
