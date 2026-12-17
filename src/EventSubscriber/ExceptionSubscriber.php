<?php

namespace App\EventSubscriber;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

// Renvoie toutes les erreurs (404 route inconnue, 405 mauvaise méthode, ...) en JSON,
// sans détail technique : le détail part dans les logs.
class ExceptionSubscriber implements EventSubscriberInterface
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    public static function getSubscribedEvents(): array
    {
        // priorité négative : après le listener de sécurité (401/403)
        return [KernelEvents::EXCEPTION => ['onKernelException', -10]];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        $this->logger->error($exception->getMessage(), ['exception' => $exception]);

        if ($exception instanceof HttpExceptionInterface) {
            $status = $exception->getStatusCode();
            $event->setResponse(new JsonResponse(
                ['error' => Response::$statusTexts[$status] ?? 'Error'],
                $status,
                $exception->getHeaders()
            ));

            return;
        }

        $event->setResponse(new JsonResponse(['error' => 'Something went wrong'], 500));
    }
}
