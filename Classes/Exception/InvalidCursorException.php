<?php

declare(strict_types=1);

namespace Calien\Notifications\Exception;

/**
 * The cursor of a list page is malformed or points to no notification of the user.
 */
final class InvalidCursorException extends NotificationException {}
