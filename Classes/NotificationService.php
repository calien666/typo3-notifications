<?php

declare(strict_types=1);

namespace Calien\Notifications;

use Calien\Notifications\Configuration\NotificationConfiguration;
use Calien\Notifications\Delivery\NotificationCenterSignal;
use Calien\Notifications\Event\BeforeNotificationIsSentEvent;
use Calien\Notifications\Exception\MissingRecipientException;
use Psr\Clock\ClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;

/**
 * Sends notifications to backend users. Works in every context, also on the command line and in message handlers,
 * where no backend user is logged in.
 */
#[Autoconfigure(public: true)]
final readonly class NotificationService
{
    public function __construct(
        private EventDispatcherInterface $eventDispatcher,
        private RecipientResolver $recipientResolver,
        private NotificationRepository $notificationRepository,
        private NotificationConfiguration $configuration,
        private ClockInterface $clock,
        private NotificationCenterSignal $notificationCenterSignal,
    ) {}

    /**
     * Stores the notification once for each active recipient.
     *
     * @return list<string> The uuids of the stored notifications; empty when no recipient is active or a listener
     *                      stopped the sending
     */
    public function notify(Notification $notification, Recipients $recipients): array
    {
        $event = new BeforeNotificationIsSentEvent($notification, $recipients);
        $this->eventDispatcher->dispatch($event);
        if ($event->isPropagationStopped()) {
            return [];
        }
        if ($event->getRecipients()->isEmpty()) {
            throw new MissingRecipientException('A notification needs at least one recipient.', 1796204012);
        }
        $userIds = $this->recipientResolver->resolve($event->getRecipients());
        if ($userIds === []) {
            return [];
        }
        $notification = $event->getNotification();
        $occurred = $this->clock->now()->getTimestamp();
        $expires = $occurred + ($notification->lifetime ?? $this->configuration->defaultLifetime);
        $uuids = $this->notificationRepository->add($notification, $userIds, $occurred, $expires);
        $this->notificationCenterSignal->forUsers($userIds);
        return $uuids;
    }
}
