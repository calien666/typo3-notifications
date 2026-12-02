<?php

declare(strict_types=1);

namespace Calien\Notifications\Hook;

use Calien\Notifications\NotificationRepository;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\DataHandling\DataHandler;

/**
 * Removes the notifications of a backend user deleted through DataHandler.
 */
#[Autoconfigure(public: true)]
final readonly class DataHandlerHook
{
    public function __construct(
        private NotificationRepository $notificationRepository,
    ) {}

    public function processCmdmap_postProcess(string $command, string $table, int|string $id, mixed $value, DataHandler $dataHandler): void
    {
        if ($table !== 'be_users' || $command !== 'delete' || (int)$id <= 0) {
            return;
        }
        $this->notificationRepository->deleteAllOfUser((int)$id);
    }
}
