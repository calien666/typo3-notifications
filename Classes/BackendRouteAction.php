<?php

declare(strict_types=1);

namespace Calien\Notifications;

use Calien\Notifications\Exception\MissingRouteException;

/**
 * The action of a notification: a link to a backend route, built for the reading user when the notification is
 * displayed. Any registered route works; a route that no longer exists or is not accessible hides the action.
 */
final readonly class BackendRouteAction
{
    /**
     * @param array<array-key, mixed> $parameters Route parameters, as for UriBuilder::buildUriFromRoute()
     * @param string $label Label reference or plain text; empty shows a generic label
     */
    public function __construct(
        public string $route,
        public array $parameters = [],
        public string $label = '',
    ) {
        if (trim($route) === '') {
            throw new MissingRouteException('The action of a notification needs a backend route.', 1796204011);
        }
    }
}
