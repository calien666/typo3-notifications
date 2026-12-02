<?php

declare(strict_types=1);

namespace Calien\Notifications\ToolbarItems;

use Calien\Notifications\Center\NotificationCenter;
use Calien\Notifications\Configuration\NotificationConfiguration;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Backend\Toolbar\RequestAwareToolbarItemInterface;
use TYPO3\CMS\Backend\Toolbar\ToolbarItemInterface;
use TYPO3\CMS\Backend\View\BackendViewFactory;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;

/**
 * The notification center in the backend toolbar: a bell with the number of unread notifications, and the list of
 * the user's notifications in its dropdown.
 */
#[Autoconfigure(public: true)]
final class NotificationCenterToolbarItem implements ToolbarItemInterface, RequestAwareToolbarItemInterface
{
    private ServerRequestInterface $request;

    public function __construct(
        private readonly NotificationCenter $notificationCenter,
        private readonly NotificationConfiguration $configuration,
        private readonly BackendViewFactory $backendViewFactory,
    ) {}

    public function setRequest(ServerRequestInterface $request): void
    {
        $this->request = $request;
    }

    public function checkAccess(): bool
    {
        return (int)($this->getBackendUser()->user['uid'] ?? 0) > 0;
    }

    public function getItem(): string
    {
        $view = $this->backendViewFactory->create($this->request, ['calien/notifications']);
        $view->assign('unread', $this->notificationCenter->countUnread($this->getBackendUser()));
        return $view->render('ToolbarItems/NotificationCenterItem');
    }

    public function hasDropDown(): bool
    {
        return true;
    }

    public function getDropDown(): string
    {
        $view = $this->backendViewFactory->create($this->request, ['calien/notifications']);
        $view->assign('refreshInterval', $this->configuration->refreshInterval);
        return $view->render('ToolbarItems/NotificationCenterDropDown');
    }

    /**
     * @return array<string, string>
     */
    public function getAdditionalAttributes(): array
    {
        return [];
    }

    public function getIndex(): int
    {
        return 35;
    }

    private function getBackendUser(): BackendUserAuthentication
    {
        return $GLOBALS['BE_USER'];
    }
}
