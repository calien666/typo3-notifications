<?php

declare(strict_types=1);

namespace Calien\Notifications\Exception;

/**
 * Base of all exceptions thrown for an invalid notification or sending.
 */
abstract class NotificationException extends \InvalidArgumentException {}
