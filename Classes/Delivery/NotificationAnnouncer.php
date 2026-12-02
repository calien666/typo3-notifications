<?php

declare(strict_types=1);

namespace Calien\Notifications\Delivery;

use Calien\Notifications\NotificationRepository;
use Calien\Notifications\Rendering\NotificationRenderer;
use Psr\Clock\ClockInterface;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Messaging\FlashMessage;
use TYPO3\CMS\Core\Messaging\FlashMessageQueue;
use TYPO3\CMS\Core\Messaging\FlashMessageService;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;

/**
 * Announces the new notifications of a backend user as toasts, through the notification queue of the flash
 * messages. Each notification is announced once, also with several sessions of the user; beyond
 * {@see self::MAXIMUM_TOASTS}, the remaining ones are summarized in one toast.
 */
final readonly class NotificationAnnouncer
{
    public const int MAXIMUM_TOASTS = 5;

    public function __construct(
        private NotificationRepository $notificationRepository,
        private NotificationRenderer $notificationRenderer,
        private FlashMessageService $flashMessageService,
        private LanguageServiceFactory $languageServiceFactory,
        private ClockInterface $clock,
    ) {}

    public function announce(BackendUserAuthentication $user): void
    {
        $userId = (int)($user->user['uid'] ?? 0);
        if ($userId === 0) {
            return;
        }
        $now = $this->clock->now()->getTimestamp();
        $queue = $this->flashMessageService->getMessageQueueByIdentifier(FlashMessageQueue::NOTIFICATION_QUEUE);
        $announced = 0;
        foreach ($this->notificationRepository->findUndelivered($userId, $now) as $notification) {
            if (!$this->notificationRepository->claimDelivery($notification->uuid, $now)) {
                continue;
            }
            $announced++;
            if ($announced > self::MAXIMUM_TOASTS) {
                continue;
            }
            $rendered = $this->notificationRenderer->render($notification, $user);
            $queue->enqueue(new FlashMessage($rendered->message, $rendered->title, $rendered->severity, true));
        }
        if ($announced > self::MAXIMUM_TOASTS) {
            $languageService = $this->languageServiceFactory->createFromUserPreferences($user);
            $queue->enqueue(new FlashMessage(
                (string)$languageService->label('notifications.messages:delivery.more.message', [$announced - self::MAXIMUM_TOASTS]),
                (string)$languageService->label('notifications.messages:delivery.more.title'),
                ContextualFeedbackSeverity::INFO,
                true
            ));
        }
    }
}
