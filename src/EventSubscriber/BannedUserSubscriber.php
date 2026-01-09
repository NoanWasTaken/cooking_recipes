<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class BannedUserSubscriber implements EventSubscriberInterface
{
    private const ALLOWED_ROUTES = [
        'app_logout',
        'app_home',
        '_profiler',
        '_wdt',
    ];

    public function __construct(
        private AuthorizationCheckerInterface $authorizationChecker,
        private TokenStorageInterface $tokenStorage,
        private UrlGeneratorInterface $urlGenerator
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 9],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $route = $request->attributes->get('_route');

        foreach (self::ALLOWED_ROUTES as $allowedRoute) {
            if (str_starts_with($route, $allowedRoute)) {
                return;
            }
        }

        $token = $this->tokenStorage->getToken();
        if (!$token || !$token->getUser()) {
            return;
        }

        if ($this->authorizationChecker->isGranted('ROLE_BANNED')) {
            if ($route !== 'app_home') {
                $event->setResponse(
                    new RedirectResponse($this->urlGenerator->generate('app_home'))
                );
            }
        }
    }
}
