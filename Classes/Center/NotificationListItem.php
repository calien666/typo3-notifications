<?php

declare(strict_types=1);

namespace Calien\Notifications\Center;

use Calien\Notifications\Rendering\RenderedNotification;
use Psr\Http\Message\UriInterface;

/**
 * A notification in the list of the notification center, with the link that opens its action and marks it read.
 */
final readonly class NotificationListItem
{
    public function __construct(
        public RenderedNotification $notification,
        public ?UriInterface $actionUri,
    ) {}
}
