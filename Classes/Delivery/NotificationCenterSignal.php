<?php

declare(strict_types=1);

namespace Calien\Notifications\Delivery;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Context\Context;

/**
 * Tells the notification center of the current backend user to update itself with the next response, when its
 * notifications changed in this request. Other users' centers pick up changes with their periodic refresh.
 */
final readonly class NotificationCenterSignal
{
    public const string SIGNAL = 'updateNotificationCenter';

    public function __construct(
        private Context $context,
    ) {}

    /**
     * @param list<int> $userIds The users whose notifications changed
     */
    public function forUsers(array $userIds): void
    {
        $currentUserId = (int)$this->context->getPropertyFromAspect('backend.user', 'id', 0);
        if ($currentUserId > 0 && in_array($currentUserId, $userIds, true)) {
            BackendUtility::setUpdateSignal(self::SIGNAL);
        }
    }
}
