<?php

declare(strict_types=1);

namespace Calien\Notifications\Tests\Functional\Storage;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class NotificationTableTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'calien/notifications',
    ];

    #[Test]
    public function aUserCanHoldOnlyOneOpenNotificationPerKey(): void
    {
        $connection = $this->get(ConnectionPool::class)->getConnectionForTable('tx_notifications_notification');
        $connection->insert('tx_notifications_notification', $this->row('uuid-1', 3, 'key'));

        $this->expectException(UniqueConstraintViolationException::class);
        $connection->insert('tx_notifications_notification', $this->row('uuid-2', 3, 'key'));
    }

    #[Test]
    public function closedNotificationsDoNotBlockTheKey(): void
    {
        $connection = $this->get(ConnectionPool::class)->getConnectionForTable('tx_notifications_notification');
        $connection->insert('tx_notifications_notification', $this->row('uuid-1', 3, null));
        $connection->insert('tx_notifications_notification', $this->row('uuid-2', 3, null));
        $connection->insert('tx_notifications_notification', $this->row('uuid-3', 3, 'key'));
        $connection->insert('tx_notifications_notification', $this->row('uuid-4', 5, 'key'));

        $this->assertSame(4, $connection->count('*', 'tx_notifications_notification', []));
    }

    /**
     * @return array<string, int|string|null>
     */
    private function row(string $uuid, int $userId, ?string $openKey): array
    {
        return [
            'uuid' => $uuid,
            'userid' => $userId,
            'title' => 'Title',
            'dedup_key' => $openKey ?? '',
            'dedup_open' => $openKey,
            'occurrences' => 1,
            'created' => 1,
            'occurred' => 1,
            'expires' => 2,
        ];
    }
}
