<?php

declare(strict_types=1);

namespace Calien\Notifications\Exception;

/**
 * A notification with a key could neither be stored nor merged, because concurrent changes of the recipient's
 * notification with that key kept interfering.
 */
final class MergeFailedException extends \RuntimeException {}
