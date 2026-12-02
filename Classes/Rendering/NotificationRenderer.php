<?php

declare(strict_types=1);

namespace Calien\Notifications\Rendering;

use Calien\Notifications\StoredNotification;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;

/**
 * Prepares a stored notification for its reader: translates title, message and action label into the reader's
 * backend language and fills in the arguments. Text that is no label reference is kept as it is.
 */
#[Autoconfigure(public: true)]
final readonly class NotificationRenderer
{
    public function __construct(
        private LanguageServiceFactory $languageServiceFactory,
        private ActionResolver $actionResolver,
    ) {}

    public function render(StoredNotification $notification, BackendUserAuthentication $reader): RenderedNotification
    {
        $languageService = $this->languageServiceFactory->createFromUserPreferences($reader);
        $hasAction = $this->actionResolver->isAvailable($notification->actionRoute, $reader);
        return new RenderedNotification(
            uuid: $notification->uuid,
            severity: $notification->severity,
            title: $this->translate($notification->title, $notification->arguments, $languageService),
            message: $this->translate($notification->message, $notification->arguments, $languageService),
            origin: $notification->origin,
            occurrences: $notification->occurrences,
            created: $notification->created,
            occurred: $notification->occurred,
            read: $notification->isRead(),
            hasAction: $hasAction,
            actionLabel: $hasAction ? $this->actionLabel($notification->actionLabel, $languageService) : '',
        );
    }

    /**
     * @param array<array-key, int|float|string|bool|null> $arguments
     */
    private function translate(string $text, array $arguments, LanguageService $languageService): string
    {
        if (trim($text) === '') {
            return '';
        }
        try {
            $translated = $languageService->label($text, $arguments, $text);
        } catch (\ValueError) {
            // The label has other placeholders than the sender's arguments fill
            $translated = $languageService->label($text, [], $text);
        }
        return (string)($translated ?? $text);
    }

    private function actionLabel(string $label, LanguageService $languageService): string
    {
        if (trim($label) === '') {
            return (string)($languageService->label('notifications.messages:action.open') ?? 'Open');
        }
        return $this->translate($label, [], $languageService);
    }
}
