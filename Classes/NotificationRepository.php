<?php

declare(strict_types=1);

namespace Calien\Notifications;

use Symfony\Component\Uid\Uuid;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Storage of notifications in the table tx_notifications_notification, one row per recipient.
 */
final readonly class NotificationRepository
{
    public function __construct(
        private ConnectionPool $connectionPool,
    ) {}

    /**
     * @param list<int> $userIds
     * @return list<string> The uuids of the stored notifications
     */
    public function add(Notification $notification, array $userIds, int $occurred, int $expires): array
    {
        $connection = $this->connectionPool->getConnectionForTable('tx_notifications_notification');
        return $connection->transactional(function (Connection $connection) use ($notification, $userIds, $occurred, $expires): array {
            $uuids = [];
            foreach ($userIds as $userId) {
                $uuid = (string)Uuid::v4();
                $connection->insert(
                    'tx_notifications_notification',
                    [
                        'uuid' => $uuid,
                        'userid' => $userId,
                        'severity' => $notification->severity->value,
                        'title' => $notification->title,
                        'message' => $notification->message,
                        'arguments' => json_encode($notification->arguments, JSON_THROW_ON_ERROR),
                        'action_route' => $notification->action->route ?? '',
                        'action_arguments' => json_encode($notification->action->parameters ?? [], JSON_THROW_ON_ERROR | JSON_FORCE_OBJECT),
                        'action_label' => $notification->action->label ?? '',
                        'origin' => $notification->origin,
                        'dedup_key' => $notification->key,
                        'dedup_open' => $notification->key !== '' ? $notification->key : null,
                        'occurrences' => 1,
                        'created' => $occurred,
                        'occurred' => $occurred,
                        'expires' => $expires,
                    ]
                );
                $uuids[] = $uuid;
            }
            return $uuids;
        });
    }
}
