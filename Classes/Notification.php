<?php

declare(strict_types=1);

namespace Calien\Notifications;

use Calien\Notifications\Exception\InvalidArgumentsException;
use Calien\Notifications\Exception\InvalidLifetimeException;
use Calien\Notifications\Exception\MissingTitleException;
use Calien\Notifications\Exception\ValueTooLongException;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;

/**
 * A notification to send with {@see NotificationService::notify()}.
 *
 * Title and message are label references (`LLL:EXT:…` or `domain.resource:identifier`) or plain text. They are
 * translated when displayed, into the language of the reading user, and their placeholders filled with the
 * arguments: sprintf placeholders with a list, ICU placeholders with a map.
 */
final readonly class Notification
{
    public const int MAXIMUM_IDENTIFIER_LENGTH = 100;

    /**
     * @param array<array-key, int|float|string|bool|null> $arguments
     * @param string $origin Identifier of the sender, e.g. "my_extension.import"
     * @param string $key Deduplication key: a notification with the same key updates the recipient's unread one
     * @param int|null $lifetime Seconds the notification is kept after its last occurrence; null uses the default
     */
    public function __construct(
        public string $title,
        public string $message = '',
        public array $arguments = [],
        public ContextualFeedbackSeverity $severity = ContextualFeedbackSeverity::INFO,
        public ?BackendRouteAction $action = null,
        public string $origin = '',
        public string $key = '',
        public ?int $lifetime = null,
    ) {
        if (trim($title) === '') {
            throw new MissingTitleException('A notification needs a title.', 1796204005);
        }
        if (mb_strlen($origin) > self::MAXIMUM_IDENTIFIER_LENGTH) {
            throw new ValueTooLongException(
                sprintf('The origin of a notification must not exceed %d characters.', self::MAXIMUM_IDENTIFIER_LENGTH),
                1796204006
            );
        }
        if (mb_strlen($key) > self::MAXIMUM_IDENTIFIER_LENGTH) {
            throw new ValueTooLongException(
                sprintf('The key of a notification must not exceed %d characters.', self::MAXIMUM_IDENTIFIER_LENGTH),
                1796204007
            );
        }
        if ($lifetime !== null && $lifetime <= 0) {
            throw new InvalidLifetimeException(
                sprintf('The lifetime of a notification must be positive, %d given.', $lifetime),
                1796204008
            );
        }
        foreach ($arguments as $name => $value) {
            if (!is_scalar($value) && $value !== null) {
                throw new InvalidArgumentsException(
                    sprintf('The argument "%s" of a notification must be scalar or null.', $name),
                    1796204009
                );
            }
        }
    }
}
