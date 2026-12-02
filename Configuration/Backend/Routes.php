<?php

declare(strict_types=1);

use Calien\Notifications\Controller\NotificationController;

return [
    'notifications_open' => [
        'path' => '/notifications/open',
        'target' => NotificationController::class . '::openAction',
    ],
];
