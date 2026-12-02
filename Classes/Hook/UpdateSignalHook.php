<?php

declare(strict_types=1);

namespace Calien\Notifications\Hook;

use TYPO3\CMS\Backend\Domain\Model\Element\ImmediateActionElement;

/**
 * Turns the update signal of the notification center into the JavaScript event its toolbar item listens to.
 */
final class UpdateSignalHook
{
    public const string EVENT = 'typo3:notification-center:update';

    /**
     * @param array<string, mixed> $params
     */
    public function dispatchEvent(array &$params): void
    {
        $params['html'] = ImmediateActionElement::dispatchCustomEvent(self::EVENT, null, true);
    }
}
