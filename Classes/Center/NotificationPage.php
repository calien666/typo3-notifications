<?php

declare(strict_types=1);

namespace Calien\Notifications\Center;

/**
 * One page of the notification center's list.
 */
final readonly class NotificationPage
{
    /**
     * @param list<NotificationListItem> $items
     * @param string|null $nextCursor Pass to {@see NotificationCenter::list()} for the next page; null on the last one
     * @param int $unread Unread notifications of the user, on all pages
     */
    public function __construct(
        public array $items,
        public ?string $nextCursor,
        public int $unread,
    ) {}
}
