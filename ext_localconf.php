<?php

declare(strict_types=1);

use Calien\Notifications\Delivery\NotificationCenterSignal;
use Calien\Notifications\Hook\DataHandlerHook;
use Calien\Notifications\Hook\UpdateSignalHook;

defined('TYPO3') or die();

(static function (): void {
    $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_befunc.php']['updateSignalHook'][NotificationCenterSignal::SIGNAL]
        = UpdateSignalHook::class . '->dispatchEvent';
    $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processCmdmapClass']['notifications'] = DataHandlerHook::class;
})();
