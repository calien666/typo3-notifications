<?php

declare(strict_types=1);

namespace Calien\Notifications\Rendering;

use TYPO3\CMS\Backend\Module\ModuleInterface;
use TYPO3\CMS\Backend\Module\ModuleProvider;
use TYPO3\CMS\Backend\Routing\Router;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;

/**
 * Decides whether the action of a notification is offered to a user: the route must exist, and when it belongs to
 * a module, the security voters must grant the user access to that module. A route without a module is offered;
 * its target checks its own permissions.
 */
final readonly class ActionResolver
{
    public function __construct(
        private Router $router,
        private ModuleProvider $moduleProvider,
    ) {}

    public function isAvailable(string $route, BackendUserAuthentication $user): bool
    {
        if ($route === '' || !$this->router->hasRoute($route)) {
            return false;
        }
        $module = $this->router->getRoute($route)?->getOption('module');
        if (!$module instanceof ModuleInterface) {
            return true;
        }
        return $this->moduleProvider->accessGranted($module->getIdentifier(), $user);
    }
}
