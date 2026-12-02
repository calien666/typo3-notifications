<?php

declare(strict_types=1);

namespace Calien\Notifications\Tests\Functional\Sending;

use Calien\Notifications\BackendRouteAction;
use Calien\Notifications\Event\BeforeNotificationIsSentEvent;
use Calien\Notifications\Exception\MissingRecipientException;
use Calien\Notifications\Notification;
use Calien\Notifications\NotificationService;
use Calien\Notifications\Recipients;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\DependencyInjection\Container;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\EventDispatcher\ListenerProvider;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class NotificationServiceTest extends FunctionalTestCase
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
    public function notificationIsStoredWithoutABackendUserInContext(): void
    {
        $subject = $this->get(NotificationService::class);

        $uuids = $subject->notify(new Notification(title: 'Import finished'), Recipients::users(3));

        $this->assertCount(1, $uuids);
        $this->assertSame([3], $this->storedRecipients());
        $this->assertArrayNotHasKey('BE_USER', $GLOBALS);
    }

    /**
     * @param list<int> $expectedRecipients
     */
    #[Test]
    #[DataProvider('recipientsDataProvider')]
    public function recipientsAreResolvedToActiveUsers(Recipients $recipients, array $expectedRecipients): void
    {
        $subject = $this->get(NotificationService::class);

        $uuids = $subject->notify(new Notification(title: 'Title'), $recipients);

        $this->assertCount(count($expectedRecipients), $uuids);
        $this->assertSame($expectedRecipients, $this->storedRecipients());
    }

    public static function recipientsDataProvider(): \Generator
    {
        yield 'single user' => [
            'recipients' => Recipients::users(10),
            'expectedRecipients' => [10],
        ];
        yield 'group with active, inactive and inherited members' => [
            'recipients' => Recipients::groups(2),
            'expectedRecipients' => [3, 8],
        ];
        yield 'group including the group as subgroup' => [
            'recipients' => Recipients::groups(4),
            'expectedRecipients' => [8],
        ];
        yield 'all active administrators' => [
            'recipients' => Recipients::administrators(),
            'expectedRecipients' => [1, 2],
        ];
        yield 'inactive users only' => [
            'recipients' => Recipients::users(5, 6, 7, 9, 11),
            'expectedRecipients' => [],
        ];
        yield 'user named directly and through a group' => [
            'recipients' => Recipients::users(3)->with(Recipients::groups(2)),
            'expectedRecipients' => [3, 8],
        ];
        yield 'user that does not exist' => [
            'recipients' => Recipients::users(99),
            'expectedRecipients' => [],
        ];
    }

    #[Test]
    public function contentIsStored(): void
    {
        $subject = $this->get(NotificationService::class);
        $before = time();

        [$uuid] = $subject->notify(
            new Notification(
                title: 'notifications.messages:test.title',
                message: 'Created %d records',
                arguments: [120],
                severity: ContextualFeedbackSeverity::WARNING,
                action: new BackendRouteAction('record_edit', ['edit' => ['pages' => [1 => 'edit']]], 'Open page'),
                origin: 'tests',
                key: 'tests.key',
                lifetime: 3600,
            ),
            Recipients::users(3),
        );

        $row = $this->get(ConnectionPool::class)->getConnectionForTable('tx_notifications_notification')
            ->select(['*'], 'tx_notifications_notification', ['uuid' => $uuid])->fetchAssociative();
        $this->assertIsArray($row);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $uuid);
        $this->assertSame(ContextualFeedbackSeverity::WARNING->value, (int)$row['severity']);
        $this->assertSame('notifications.messages:test.title', $row['title']);
        $this->assertSame('Created %d records', $row['message']);
        $this->assertSame('[120]', $row['arguments']);
        $this->assertSame('record_edit', $row['action_route']);
        $this->assertSame('{"edit":{"pages":{"1":"edit"}}}', $row['action_arguments']);
        $this->assertSame('Open page', $row['action_label']);
        $this->assertSame('tests', $row['origin']);
        $this->assertSame('tests.key', $row['dedup_key']);
        $this->assertSame('tests.key', $row['dedup_open']);
        $this->assertSame(1, (int)$row['occurrences']);
        $this->assertSame(0, (int)$row['delivered']);
        $this->assertSame(0, (int)$row['read_time']);
        $this->assertGreaterThanOrEqual($before, (int)$row['created']);
        $this->assertSame((int)$row['created'], (int)$row['occurred']);
        $this->assertSame((int)$row['occurred'] + 3600, (int)$row['expires']);
    }

    #[Test]
    public function notificationWithoutKeyDoesNotBlockAKey(): void
    {
        $subject = $this->get(NotificationService::class);

        [$uuid] = $subject->notify(new Notification(title: 'Title'), Recipients::users(3));

        $row = $this->get(ConnectionPool::class)->getConnectionForTable('tx_notifications_notification')
            ->select(['dedup_open', 'expires', 'occurred'], 'tx_notifications_notification', ['uuid' => $uuid])->fetchAssociative();
        $this->assertIsArray($row);
        $this->assertNull($row['dedup_open']);
        $this->assertSame((int)$row['occurred'] + 30 * 86400, (int)$row['expires']);
    }

    #[Test]
    public function missingRecipientsAreRejected(): void
    {
        $subject = $this->get(NotificationService::class);

        $this->expectException(MissingRecipientException::class);
        $this->expectExceptionCode(1796204012);

        try {
            $subject->notify(new Notification(title: 'Title'), Recipients::users());
        } finally {
            $this->assertSame([], $this->storedRecipients());
        }
    }

    #[Test]
    public function listenerCanStopTheSending(): void
    {
        $this->registerListener(static function (BeforeNotificationIsSentEvent $event): void {
            $event->stop();
        });
        $subject = $this->get(NotificationService::class);

        $uuids = $subject->notify(new Notification(title: 'Title'), Recipients::users(3));

        $this->assertSame([], $uuids);
        $this->assertSame([], $this->storedRecipients());
    }

    #[Test]
    public function listenerCanChangeRecipientsAndContent(): void
    {
        $this->registerListener(static function (BeforeNotificationIsSentEvent $event): void {
            $event->setRecipients($event->getRecipients()->with(Recipients::users(10)));
            $event->setNotification(new Notification(title: 'Changed'));
        });
        $subject = $this->get(NotificationService::class);

        $subject->notify(new Notification(title: 'Title'), Recipients::users(3));

        $this->assertSame([3, 10], $this->storedRecipients());
        $titles = $this->get(ConnectionPool::class)->getConnectionForTable('tx_notifications_notification')
            ->select(['title'], 'tx_notifications_notification')->fetchFirstColumn();
        $this->assertSame(['Changed', 'Changed'], $titles);
    }

    private function registerListener(\Closure $listener): void
    {
        /** @var Container $container */
        $container = $this->get('service_container');
        $container->set('notifications-test-listener', $listener);
        $this->get(ListenerProvider::class)->addListener(BeforeNotificationIsSentEvent::class, 'notifications-test-listener');
    }

    /**
     * @return list<int>
     */
    private function storedRecipients(): array
    {
        $queryBuilder = $this->get(ConnectionPool::class)->getQueryBuilderForTable('tx_notifications_notification');
        $result = $queryBuilder
            ->select('userid')
            ->from('tx_notifications_notification')
            ->orderBy('userid')
            ->executeQuery();
        $recipients = [];
        while ($row = $result->fetchAssociative()) {
            $recipients[] = (int)$row['userid'];
        }
        return $recipients;
    }
}
