<?php

declare(strict_types=1);

use TYPO3\CMS\Scheduler\Task\TableGarbageCollectionTask;

defined('TYPO3') or die();

(static function (): void {
    if (!isset($GLOBALS['TCA']['tx_scheduler_task'])) {
        return;
    }
    $GLOBALS['TCA']['tx_scheduler_task']['types'][TableGarbageCollectionTask::class]['taskOptions']['tables']['tx_notifications_notification'] = [
        'expireField' => 'expires',
    ];
})();
