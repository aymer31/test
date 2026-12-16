<?php

namespace App\Http;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/** Donne le même format à toutes les erreurs de l'API. */
#[AsEventListener(priority: -10)] // après la journalisation par Symfony
final class ApiErrorListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $error = $event->getThrowable();
        $status = $error instanceof HttpExceptionInterface ? $error->getStatusCode() : 500;

        [$code, $message] = match (true) {
            $error instanceof ApiError => [$error->errorCode, $error->getMessage()],
            404 === $status => ['not_found', 'Cette ressource est introuvable.'],
            405 === $status => ['method_not_allowed', 'Cette action n\'est pas possible à cette adresse.'],
            $status < 500 => ['bad_request', 'La requête est invalide.'],
            default => ['server_error', 'Le serveur a rencontré un problème.'],
        };

        $event->setResponse(new JsonResponse([
            'error' => [
                'code' => $code,
                'message' => $message,
                'fields' => (object) ($error instanceof ApiError ? $error->fields : []),
            ],
        ], $status, $error instanceof HttpExceptionInterface ? $error->getHeaders() : []));
    }
}
