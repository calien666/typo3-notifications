<?php

declare(strict_types=1);

namespace Calien\Notifications;

use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;

/**
 * A notification as stored for one recipient, untranslated. Read it through {@see NotificationRepository}.
 */
final readonly class StoredNotification
{
    /**
     * @param array<array-key, int|float|string|bool|null> $arguments
     * @param array<array-key, mixed> $actionParameters
     */
    public function __construct(
        public string $uuid,
        public int $userId,
        public ContextualFeedbackSeverity $severity,
        public string $title,
        public string $message,
        public array $arguments,
        public string $actionRoute,
        public array $actionParameters,
        public string $actionLabel,
        public string $origin,
        public string $key,
        public int $occurrences,
        public int $created,
        public int $occurred,
        public int $delivered,
        public int $readTime,
        public int $expires,
    ) {}

    public function isRead(): bool
    {
        return $this->readTime > 0;
    }
}
