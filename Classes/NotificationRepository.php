<?php

declare(strict_types=1);

namespace Calien\Notifications;

use Calien\Notifications\Exception\MergeFailedException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\Uid\Uuid;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;

/**
 * Storage of notifications in the table tx_notifications_notification, one row per recipient.
 */
final readonly class NotificationRepository
{
    public function __construct(
        private ConnectionPool $connectionPool,
    ) {}

    public function findOneForUser(string $uuid, int $userId): ?StoredNotification
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tx_notifications_notification');
        $row = $queryBuilder
            ->select('*')
            ->from('tx_notifications_notification')
            ->where(
                $queryBuilder->expr()->eq('uuid', $queryBuilder->createNamedParameter($uuid)),
                $queryBuilder->expr()->eq('userid', $queryBuilder->createNamedParameter($userId, Connection::PARAM_INT))
            )
            ->executeQuery()
            ->fetchAssociative();
        return $row === false ? null : $this->createFromRow($row);
    }

    /**
     * Unread notifications of the user that were not announced yet and have not expired, the most recent first.
     *
     * @return list<StoredNotification>
     */
    public function findUndelivered(int $userId, int $now): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tx_notifications_notification');
        $result = $queryBuilder
            ->select('*')
            ->from('tx_notifications_notification')
            ->where(
                $queryBuilder->expr()->eq('userid', $queryBuilder->createNamedParameter($userId, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('delivered', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('read_time', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                $queryBuilder->expr()->gt('expires', $queryBuilder->createNamedParameter($now, Connection::PARAM_INT))
            )
            ->orderBy('occurred', 'DESC')
            ->addOrderBy('uuid')
            ->executeQuery();
        $notifications = [];
        while ($row = $result->fetchAssociative()) {
            $notifications[] = $this->createFromRow($row);
        }
        return $notifications;
    }

    /**
     * Marks the notification as announced, unless another request did so first.
     *
     * @return bool Whether this call marked it, and the caller announces it
     */
    public function claimDelivery(string $uuid, int $now): bool
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tx_notifications_notification');
        return $queryBuilder
            ->update('tx_notifications_notification')
            ->set('delivered', $now, true, Connection::PARAM_INT)
            ->where(
                $queryBuilder->expr()->eq('uuid', $queryBuilder->createNamedParameter($uuid)),
                $queryBuilder->expr()->eq('delivered', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT))
            )
            ->executeStatement() === 1;
    }

    public function countUnread(int $userId, int $now): int
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tx_notifications_notification');
        return (int)$queryBuilder
            ->count('uuid')
            ->from('tx_notifications_notification')
            ->where(
                $queryBuilder->expr()->eq('userid', $queryBuilder->createNamedParameter($userId, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('read_time', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                $queryBuilder->expr()->gt('expires', $queryBuilder->createNamedParameter($now, Connection::PARAM_INT))
            )
            ->executeQuery()
            ->fetchOne();
    }

    /**
     * Notifications of the user that have not expired, the most recent first. Pass the last notification of the
     * previous page to get the next one.
     *
     * @return list<StoredNotification>
     */
    public function findPage(int $userId, int $now, int $limit, ?StoredNotification $after = null): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tx_notifications_notification');
        $queryBuilder
            ->select('*')
            ->from('tx_notifications_notification')
            ->where(
                $queryBuilder->expr()->eq('userid', $queryBuilder->createNamedParameter($userId, Connection::PARAM_INT)),
                $queryBuilder->expr()->gt('expires', $queryBuilder->createNamedParameter($now, Connection::PARAM_INT))
            )
            ->orderBy('occurred', 'DESC')
            ->addOrderBy('uuid')
            ->setMaxResults($limit);
        if ($after !== null) {
            $queryBuilder->andWhere(
                $queryBuilder->expr()->or(
                    $queryBuilder->expr()->lt('occurred', $queryBuilder->createNamedParameter($after->occurred, Connection::PARAM_INT)),
                    $queryBuilder->expr()->and(
                        $queryBuilder->expr()->eq('occurred', $queryBuilder->createNamedParameter($after->occurred, Connection::PARAM_INT)),
                        $queryBuilder->expr()->gt('uuid', $queryBuilder->createNamedParameter($after->uuid))
                    )
                )
            );
        }
        $result = $queryBuilder->executeQuery();
        $notifications = [];
        while ($row = $result->fetchAssociative()) {
            $notifications[] = $this->createFromRow($row);
        }
        return $notifications;
    }

    /**
     * Marks the notification read, or all unread notifications of the user with $uuid null. Reading releases the
     * key of the notification, so the next occurrence creates a new one.
     *
     * @return int The number of notifications marked
     */
    public function markRead(int $userId, ?string $uuid, int $now): int
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tx_notifications_notification');
        $queryBuilder
            ->update('tx_notifications_notification')
            ->set('read_time', $now, true, Connection::PARAM_INT)
            ->set('dedup_open', null, true, Connection::PARAM_NULL)
            ->where(
                $queryBuilder->expr()->eq('userid', $queryBuilder->createNamedParameter($userId, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('read_time', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT))
            );
        if ($uuid !== null) {
            $queryBuilder->andWhere($queryBuilder->expr()->eq('uuid', $queryBuilder->createNamedParameter($uuid)));
        }
        return $queryBuilder->executeStatement();
    }

    /**
     * Marks a read notification unread again, without announcing it again. It takes its key back only when no
     * other unread notification of the user holds it; otherwise it stays unread without merging later occurrences.
     *
     * @return bool Whether the notification exists for the user
     */
    public function markUnread(int $userId, string $uuid): bool
    {
        $notification = $this->findOneForUser($uuid, $userId);
        if ($notification === null) {
            return false;
        }
        if (!$notification->isRead()) {
            return true;
        }
        $connection = $this->connectionPool->getConnectionForTable('tx_notifications_notification');
        if ($notification->key !== '') {
            $connection->beginTransaction();
            try {
                $connection->update(
                    'tx_notifications_notification',
                    ['read_time' => 0, 'dedup_open' => $notification->key],
                    ['uuid' => $uuid, 'userid' => $userId]
                );
                $connection->commit();
                return true;
            } catch (UniqueConstraintViolationException) {
                $connection->rollBack();
            }
        }
        $connection->update('tx_notifications_notification', ['read_time' => 0], ['uuid' => $uuid, 'userid' => $userId]);
        return true;
    }

    /**
     * Deletes the notification, or all read notifications of the user with $uuid null.
     *
     * @return int The number of deleted notifications
     */
    public function delete(int $userId, ?string $uuid): int
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tx_notifications_notification');
        $queryBuilder
            ->delete('tx_notifications_notification')
            ->where($queryBuilder->expr()->eq('userid', $queryBuilder->createNamedParameter($userId, Connection::PARAM_INT)));
        if ($uuid !== null) {
            $queryBuilder->andWhere($queryBuilder->expr()->eq('uuid', $queryBuilder->createNamedParameter($uuid)));
        } else {
            $queryBuilder->andWhere($queryBuilder->expr()->gt('read_time', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)));
        }
        return $queryBuilder->executeStatement();
    }

    public function deleteAllOfUser(int $userId): void
    {
        $this->connectionPool->getConnectionForTable('tx_notifications_notification')
            ->delete('tx_notifications_notification', ['userid' => $userId]);
    }

    /**
     * Stores the notification for each user. With a key, a user's unread notification with the same key is updated
     * instead; see {@see self::merge()}.
     *
     * @param list<int> $userIds
     * @return list<string> The uuids of the stored or updated notifications
     */
    public function add(Notification $notification, array $userIds, int $occurred, int $expires): array
    {
        $connection = $this->connectionPool->getConnectionForTable('tx_notifications_notification');
        return $connection->transactional(function (Connection $connection) use ($notification, $userIds, $occurred, $expires): array {
            $uuids = [];
            foreach ($userIds as $userId) {
                $uuids[] = $notification->key === ''
                    ? $this->insert($connection, $notification, $userId, $occurred, $expires)
                    : $this->insertOrMerge($connection, $notification, $userId, $occurred, $expires);
            }
            return $uuids;
        });
    }

    /**
     * The unique index on the user and the key of unread notifications decides between insert and merge, so two
     * processes sending the same key at the same time still leave a single unread notification.
     */
    private function insertOrMerge(Connection $connection, Notification $notification, int $userId, int $occurred, int $expires): string
    {
        for ($attempt = 0; $attempt < 3; $attempt++) {
            // A nested transaction is a savepoint: a failed insert must not abort the outer transaction (PostgreSQL)
            $connection->beginTransaction();
            try {
                $uuid = $this->insert($connection, $notification, $userId, $occurred, $expires);
                $connection->commit();
                return $uuid;
            } catch (UniqueConstraintViolationException) {
                $connection->rollBack();
            }
            $uuid = $this->merge($connection, $notification, $userId, $occurred, $expires);
            if ($uuid !== null) {
                return $uuid;
            }
        }
        throw new MergeFailedException(
            sprintf('The notification with key "%s" for user %d could neither be stored nor merged.', $notification->key, $userId),
            1796204272
        );
    }

    /**
     * Updates the user's unread notification with the key to the latest content and counts the occurrence. A raised
     * severity resets the delivery, so the notification is announced again.
     *
     * @return string|null The uuid, or null when the notification was read or deleted in the meantime
     */
    private function merge(Connection $connection, Notification $notification, int $userId, int $occurred, int $expires): ?string
    {
        $queryBuilder = $connection->createQueryBuilder();
        $stored = $queryBuilder
            ->select('uuid', 'severity')
            ->from('tx_notifications_notification')
            ->where(
                $queryBuilder->expr()->eq('userid', $queryBuilder->createNamedParameter($userId, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('dedup_open', $queryBuilder->createNamedParameter($notification->key))
            )
            ->executeQuery()
            ->fetchAssociative();
        if ($stored === false) {
            return null;
        }
        $queryBuilder = $connection->createQueryBuilder();
        $queryBuilder
            ->update('tx_notifications_notification')
            ->set('severity', $notification->severity->value, true, Connection::PARAM_INT)
            ->set('title', $notification->title)
            ->set('message', $notification->message)
            ->set('arguments', json_encode($notification->arguments, JSON_THROW_ON_ERROR))
            ->set('action_route', $notification->action->route ?? '')
            ->set('action_arguments', $this->encodeActionArguments($notification))
            ->set('action_label', $notification->action->label ?? '')
            ->set('origin', $notification->origin)
            ->set('occurrences', $queryBuilder->quoteIdentifier('occurrences') . ' + 1', false)
            ->set('occurred', $occurred, true, Connection::PARAM_INT)
            ->set('expires', $expires, true, Connection::PARAM_INT)
            ->where(
                $queryBuilder->expr()->eq('uuid', $queryBuilder->createNamedParameter($stored['uuid'])),
                $queryBuilder->expr()->eq('dedup_open', $queryBuilder->createNamedParameter($notification->key))
            );
        if ($notification->severity->value > (int)$stored['severity']) {
            $queryBuilder->set('delivered', 0, true, Connection::PARAM_INT);
        }
        return $queryBuilder->executeStatement() === 1 ? (string)$stored['uuid'] : null;
    }

    private function insert(Connection $connection, Notification $notification, int $userId, int $occurred, int $expires): string
    {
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
                'action_arguments' => $this->encodeActionArguments($notification),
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
        return $uuid;
    }

    private function encodeActionArguments(Notification $notification): string
    {
        return json_encode($notification->action->parameters ?? [], JSON_THROW_ON_ERROR | JSON_FORCE_OBJECT);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function createFromRow(array $row): StoredNotification
    {
        $arguments = json_decode((string)($row['arguments'] ?? ''), true) ?? [];
        $actionParameters = json_decode((string)($row['action_arguments'] ?? ''), true) ?? [];
        return new StoredNotification(
            uuid: (string)$row['uuid'],
            userId: (int)$row['userid'],
            severity: ContextualFeedbackSeverity::tryFrom((int)$row['severity']) ?? ContextualFeedbackSeverity::INFO,
            title: (string)$row['title'],
            message: (string)$row['message'],
            arguments: is_array($arguments) ? $arguments : [],
            actionRoute: (string)$row['action_route'],
            actionParameters: is_array($actionParameters) ? $actionParameters : [],
            actionLabel: (string)$row['action_label'],
            origin: (string)$row['origin'],
            key: (string)$row['dedup_key'],
            occurrences: (int)$row['occurrences'],
            created: (int)$row['created'],
            occurred: (int)$row['occurred'],
            delivered: (int)$row['delivered'],
            readTime: (int)$row['read_time'],
            expires: (int)$row['expires'],
        );
    }
}
