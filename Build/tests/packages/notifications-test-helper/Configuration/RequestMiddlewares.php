<?php

declare(strict_types=1);

use Calien\NotificationsTestHelper\Middleware\SendNotification;

return [
    'backend' => [
        'calien/notifications-test-helper/send' => [
            'target' => SendNotification::class,
            'before' => [
                'typo3/cms-backend/backend-routing',
            ],
        ],
    ],
];
