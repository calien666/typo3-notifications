<?php

declare(strict_types=1);

namespace Calien\Notifications\Exception;

/**
 * The lifetime of a notification is not a positive number of seconds.
 */
final class InvalidLifetimeException extends NotificationException {}
