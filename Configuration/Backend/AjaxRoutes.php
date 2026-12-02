<?php

declare(strict_types=1);

use Calien\Notifications\Controller\NotificationController;

return [
    'notifications_list' => [
        'path' => '/notifications/list',
        'methods' => ['GET'],
        'target' => NotificationController::class . '::listAction',
    ],
    'notifications_count' => [
        'path' => '/notifications/count',
        'methods' => ['GET'],
        'target' => NotificationController::class . '::countAction',
    ],
    'notifications_mark' => [
        'path' => '/notifications/mark',
        'methods' => ['POST'],
        'target' => NotificationController::class . '::markAction',
    ],
    'notifications_delete' => [
        'path' => '/notifications/delete',
        'methods' => ['POST'],
        'target' => NotificationController::class . '::deleteAction',
    ],
];
