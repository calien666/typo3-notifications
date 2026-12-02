<?php

declare(strict_types=1);

use Calien\Notifications\Middleware\NotificationDelivery;

return [
    'backend' => [
        'calien/notifications/delivery' => [
            'target' => NotificationDelivery::class,
            'after' => [
                'typo3/cms-backend/authentication',
            ],
        ],
    ],
];
