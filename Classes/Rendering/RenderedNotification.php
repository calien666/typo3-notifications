<?php

declare(strict_types=1);

namespace Calien\Notifications\Rendering;

use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;

/**
 * A notification prepared for one reader: texts translated into the reader's language, the action only when it is
 * available to the reader. Texts are plain text and must be escaped on output.
 */
final readonly class RenderedNotification
{
    public function __construct(
        public string $uuid,
        public ContextualFeedbackSeverity $severity,
        public string $title,
        public string $message,
        public string $origin,
        public int $occurrences,
        public int $created,
        public int $occurred,
        public bool $read,
        public bool $hasAction,
        public string $actionLabel,
    ) {}
}
