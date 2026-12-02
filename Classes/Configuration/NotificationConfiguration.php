<?php

declare(strict_types=1);

namespace Calien\Notifications\Configuration;

/**
 * Settings of the notifications, built by {@see NotificationConfigurationFactory}.
 */
final readonly class NotificationConfiguration
{
    public function __construct(
        /** Lifetime of a notification in seconds, counted from its last occurrence */
        public int $defaultLifetime,
        /** Interval in seconds at which an open backend refreshes the unread count */
        public int $refreshInterval,
    ) {}
}
