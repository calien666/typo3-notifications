<?php

declare(strict_types=1);

namespace Calien\Notifications\Tests\Functional\Deduplication;

use Calien\Notifications\Notification;
use Calien\Notifications\NotificationService;
use Calien\Notifications\Recipients;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class DeduplicationTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'calien/notifications',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/BackendUsers.csv');
    }

    #[Test]
    public function repeatedKeyIsMergedIntoTheUnreadNotification(): void
    {
        $subject = $this->get(NotificationService::class);

        $uuids = [];
        for ($i = 0; $i < 12; $i++) {
            $uuids[] = $subject->notify(new Notification(title: 'API unreachable', key: 'tests.api'), Recipients::users(3))[0];
        }

        $rows = $this->rows();
        $this->assertCount(1, $rows);
        $this->assertSame(12, (int)$rows[0]['occurrences']);
        $this->assertSame([$rows[0]['uuid']], array_values(array_unique($uuids)));
    }

    #[Test]
    public function keysAreComparedPerRecipient(): void
    {
        $subject = $this->get(NotificationService::class);

        $subject->notify(new Notification(title: 'Title', key: 'tests.key'), Recipients::users(3));
        $subject->notify(new Notification(title: 'Title', key: 'tests.key'), Recipients::users(10));

        $this->assertSame([3, 10], array_map(static fn(array $row): int => (int)$row['userid'], $this->rows()));
    }

    #[Test]
    public function mergeKeepsTheFirstAndRecordsTheLastOccurrence(): void
    {
        $subject = $this->get(NotificationService::class);
        $subject->notify(
            new Notification(title: 'First', message: 'first', arguments: [1], origin: 'first', key: 'tests.key', lifetime: 60),
            Recipients::users(3),
        );
        $this->setColumns(['created' => 1000, 'occurred' => 1000, 'expires' => 1060]);

        $subject->notify(
            new Notification(title: 'Second', message: 'second', arguments: [2], origin: 'second', key: 'tests.key', lifetime: 3600),
            Recipients::users(3),
        );

        $row = $this->rows()[0];
        $this->assertSame('Second', $row['title']);
        $this->assertSame('second', $row['message']);
        $this->assertSame('[2]', $row['arguments']);
        $this->assertSame('second', $row['origin']);
        $this->assertSame(2, (int)$row['occurrences']);
        $this->assertSame(1000, (int)$row['created']);
        $this->assertGreaterThan(1000, (int)$row['occurred']);
        $this->assertSame((int)$row['occurred'] + 3600, (int)$row['expires']);
    }

    #[Test]
    public function sameSeverityStaysSilent(): void
    {
        $subject = $this->get(NotificationService::class);
        $subject->notify(new Notification(title: 'Title', severity: ContextualFeedbackSeverity::WARNING, key: 'tests.key'), Recipients::users(3));
        $this->setColumns(['delivered' => 1234]);

        $subject->notify(new Notification(title: 'Title', severity: ContextualFeedbackSeverity::WARNING, key: 'tests.key'), Recipients::users(3));

        $this->assertSame(1234, (int)$this->rows()[0]['delivered']);
    }

    #[Test]
    public function raisedSeverityIsAnnouncedAgain(): void
    {
        $subject = $this->get(NotificationService::class);
        $subject->notify(new Notification(title: 'Title', severity: ContextualFeedbackSeverity::WARNING, key: 'tests.key'), Recipients::users(3));
        $this->setColumns(['delivered' => 1234]);

        $subject->notify(new Notification(title: 'Title', severity: ContextualFeedbackSeverity::ERROR, key: 'tests.key'), Recipients::users(3));

        $row = $this->rows()[0];
        $this->assertSame(0, (int)$row['delivered']);
        $this->assertSame(ContextualFeedbackSeverity::ERROR->value, (int)$row['severity']);
    }

    #[Test]
    public function loweredSeverityStaysSilentAndIsStored(): void
    {
        $subject = $this->get(NotificationService::class);
        $subject->notify(new Notification(title: 'Title', severity: ContextualFeedbackSeverity::WARNING, key: 'tests.key'), Recipients::users(3));
        $this->setColumns(['delivered' => 1234]);

        $subject->notify(new Notification(title: 'Title', severity: ContextualFeedbackSeverity::INFO, key: 'tests.key'), Recipients::users(3));

        $row = $this->rows()[0];
        $this->assertSame(1234, (int)$row['delivered']);
        $this->assertSame(ContextualFeedbackSeverity::INFO->value, (int)$row['severity']);
    }

    #[Test]
    public function readNotificationIsNotReused(): void
    {
        $subject = $this->get(NotificationService::class);
        $subject->notify(new Notification(title: 'Title', key: 'tests.key'), Recipients::users(3));
        $this->setColumns(['read_time' => 1234, 'dedup_open' => null]);

        $subject->notify(new Notification(title: 'Title', key: 'tests.key'), Recipients::users(3));

        $rows = $this->rows();
        $this->assertCount(2, $rows);
        $this->assertSame(1, (int)$rows[1]['occurrences']);
        $this->assertSame(0, (int)$rows[1]['delivered']);
    }

    #[Test]
    public function notificationsWithoutKeyAreNotMerged(): void
    {
        $subject = $this->get(NotificationService::class);

        $subject->notify(new Notification(title: 'Title'), Recipients::users(3));
        $subject->notify(new Notification(title: 'Title'), Recipients::users(3));

        $this->assertCount(2, $this->rows());
    }

    #[Test]
    public function notificationStoredByAnotherProcessIsMergedInto(): void
    {
        $this->get(ConnectionPool::class)->getConnectionForTable('tx_notifications_notification')->insert(
            'tx_notifications_notification',
            [
                'uuid' => 'stored-by-another-worker',
                'userid' => 3,
                'title' => 'Title',
                'dedup_key' => 'tests.key',
                'dedup_open' => 'tests.key',
                'occurrences' => 1,
                'created' => 1000,
                'occurred' => 1000,
                'expires' => 2000,
            ]
        );
        $subject = $this->get(NotificationService::class);

        $uuids = $subject->notify(new Notification(title: 'Title', key: 'tests.key'), Recipients::users(3, 10));

        $this->assertContains('stored-by-another-worker', $uuids);
        $rows = $this->rows();
        $this->assertCount(2, $rows);
        $this->assertSame(2, (int)$rows[0]['occurrences']);
    }

    /**
     * @param array<string, int|null> $values
     */
    private function setColumns(array $values): void
    {
        $this->get(ConnectionPool::class)->getConnectionForTable('tx_notifications_notification')
            ->update('tx_notifications_notification', $values, ['userid' => 3]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(): array
    {
        $queryBuilder = $this->get(ConnectionPool::class)->getQueryBuilderForTable('tx_notifications_notification');
        $result = $queryBuilder
            ->select('*')
            ->from('tx_notifications_notification')
            ->orderBy('userid')
            ->addOrderBy('created')
            ->addOrderBy('read_time', 'DESC')
            ->executeQuery();
        $rows = [];
        while ($row = $result->fetchAssociative()) {
            $rows[] = $row;
        }
        return $rows;
    }
}
