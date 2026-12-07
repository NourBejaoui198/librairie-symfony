<?php

namespace App\EventSubscriber;

use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class AdminAuditSubscriber implements EventSubscriberInterface
{
    public function __construct(
        #[Autowire(service: 'monolog.logger.admin_audit')]
        private LoggerInterface $logger,
        private Security $security,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::RESPONSE => 'onResponse'];
    }

    public function onResponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();

        // Seulement la requête principale, sous /admin, et les actions qui modifient (POST)
        if (!$event->isMainRequest()
            || !str_starts_with($request->getPathInfo(), '/admin')
            || !$request->isMethod('POST')
        ) {
            return;
        }

        $user = $this->security->getUser();

        // On n'enregistre jamais le contenu du formulaire (pas de mot de passe dans le journal)
        $this->logger->info('Action admin', [
            'utilisateur' => $user?->getUserIdentifier() ?? 'anonyme',
            'route' => $request->attributes->get('_route'),
            'chemin' => $request->getPathInfo(),
            'ip' => $request->getClientIp(),
            'statut_http' => $event->getResponse()->getStatusCode(),
        ]);
    }
}