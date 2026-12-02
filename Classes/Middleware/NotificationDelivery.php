<?php

declare(strict_types=1);

namespace Calien\Notifications\Middleware;

use Calien\Notifications\Delivery\NotificationAnnouncer;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Backend\Routing\Route;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;

/**
 * Announces the new notifications of the authenticated backend user on every backend request that is no AJAX
 * request, before the response is rendered.
 */
#[Autoconfigure(public: true)]
final readonly class NotificationDelivery implements MiddlewareInterface
{
    public function __construct(
        private NotificationAnnouncer $notificationAnnouncer,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $route = $request->getAttribute('route');
        $user = $GLOBALS['BE_USER'] ?? null;
        $isAjax = $route instanceof Route && (bool)($route->getOption('ajax') ?? false);
        if (!$isAjax && $user instanceof BackendUserAuthentication) {
            $this->notificationAnnouncer->announce($user);
        }
        return $handler->handle($request);
    }
}
