<?php

declare(strict_types=1);

namespace Calien\Notifications\Event;

use Calien\Notifications\Notification;
use Calien\Notifications\Recipients;
use Psr\EventDispatcher\StoppableEventInterface;

/**
 * Dispatched once per sending, before anything is stored. Listeners can replace the notification or the
 * recipients, or stop the sending.
 */
final class BeforeNotificationIsSentEvent implements StoppableEventInterface
{
    private bool $stopped = false;

    public function __construct(
        private Notification $notification,
        private Recipients $recipients,
    ) {}

    public function getNotification(): Notification
    {
        return $this->notification;
    }

    public function setNotification(Notification $notification): void
    {
        $this->notification = $notification;
    }

    public function getRecipients(): Recipients
    {
        return $this->recipients;
    }

    public function setRecipients(Recipients $recipients): void
    {
        $this->recipients = $recipients;
    }

    public function stop(): void
    {
        $this->stopped = true;
    }

    public function isPropagationStopped(): bool
    {
        return $this->stopped;
    }
}
