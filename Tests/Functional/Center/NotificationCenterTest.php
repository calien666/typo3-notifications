<?php

declare(strict_types=1);

namespace Calien\Notifications\Tests\Functional\Center;

use Calien\Notifications\BackendRouteAction;
use Calien\Notifications\Center\NotificationCenter;
use Calien\Notifications\Notification;
use Calien\Notifications\NotificationRepository;
use Calien\Notifications\NotificationService;
use Calien\Notifications\Recipients;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class NotificationCenterTest extends FunctionalTestCase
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
    public function listShowsOwnNotificationsMostRecentFirst(): void
    {
        $first = $this->send('First', 10, occurred: 1000);
        $second = $this->send('Second', 10, occurred: 2000);
        $this->send('Of another user', 3, occurred: 3000);
        $subject = $this->get(NotificationCenter::class);

        $page = $subject->list($this->setUpBackendUser(10));

        $this->assertSame([$second, $first], array_map(static fn($item) => $item->notification->uuid, $page->items));
        $this->assertNull($page->nextCursor);
        $this->assertSame(2, $page->unread);
    }

    #[Test]
    public function listIsPaged(): void
    {
        $uuids = [];
        for ($i = 1; $i <= 5; $i++) {
            $uuids[] = $this->send('Notification ' . $i, 10, occurred: 1000);
        }
        $subject = $this->get(NotificationCenter::class);
        $user = $this->setUpBackendUser(10);

        $firstPage = $subject->list($user, null, 2);
        $secondPage = $subject->list($user, $firstPage->nextCursor, 2);
        $thirdPage = $subject->list($user, $secondPage->nextCursor, 2);

        $seen = array_map(
            static fn($item) => $item->notification->uuid,
            [...$firstPage->items, ...$secondPage->items, ...$thirdPage->items]
        );
        $this->assertCount(5, $seen);
        $this->assertEqualsCanonicalizing($uuids, $seen);
        $this->assertNull($thirdPage->nextCursor);
    }

    #[Test]
    public function expiredNotificationsAreNeitherListedNorCounted(): void
    {
        $uuid = $this->send('Expired', 10);
        $this->update($uuid, ['expires' => 1000]);
        $subject = $this->get(NotificationCenter::class);
        $user = $this->setUpBackendUser(10);

        $this->assertSame([], $subject->list($user)->items);
        $this->assertSame(0, $subject->countUnread($user));
    }

    #[Test]
    public function listOffersTheActionThroughTheOpenRoute(): void
    {
        $uuid = $this->send('With action', 10, action: new BackendRouteAction('record_edit', ['edit' => ['pages' => [1 => 'edit']]]));
        $subject = $this->get(NotificationCenter::class);

        $item = $subject->list($this->setUpBackendUser(10))->items[0];

        $this->assertNotNull($item->actionUri);
        $this->assertStringContainsString('/notifications/open', (string)$item->actionUri);
        $this->assertStringContainsString($uuid, urldecode((string)$item->actionUri));
    }

    #[Test]
    public function markingReadAndUnreadChangesTheCount(): void
    {
        $uuid = $this->send('Title', 10);
        $this->send('Other', 10);
        $subject = $this->get(NotificationCenter::class);
        $user = $this->setUpBackendUser(10);

        $this->assertTrue($subject->markRead($user, $uuid));
        $this->assertSame(1, $subject->countUnread($user));
        $this->assertTrue($subject->markUnread($user, $uuid));
        $this->assertSame(2, $subject->countUnread($user));
    }

    #[Test]
    public function markingUnreadDoesNotAnnounceAgain(): void
    {
        $uuid = $this->send('Title', 10);
        $this->update($uuid, ['delivered' => 1234]);
        $subject = $this->get(NotificationCenter::class);
        $user = $this->setUpBackendUser(10);

        $subject->markRead($user, $uuid);
        $subject->markUnread($user, $uuid);

        $this->assertSame(1234, $this->get(NotificationRepository::class)->findOneForUser($uuid, 10)?->delivered);
    }

    #[Test]
    public function markingReadReleasesTheKey(): void
    {
        $uuid = $this->send('Title', 10, key: 'tests.key');
        $subject = $this->get(NotificationCenter::class);

        $subject->markRead($this->setUpBackendUser(10), $uuid);
        $this->get(NotificationService::class)->notify(new Notification(title: 'Again', key: 'tests.key'), Recipients::users(10));

        $this->assertSame(2, $this->countRows());
    }

    #[Test]
    public function markingUnreadKeepsASingleOpenNotificationPerKey(): void
    {
        $read = $this->send('Read', 10, key: 'tests.key');
        $subject = $this->get(NotificationCenter::class);
        $user = $this->setUpBackendUser(10);
        $subject->markRead($user, $read);
        $this->get(NotificationService::class)->notify(new Notification(title: 'Open', key: 'tests.key'), Recipients::users(10));

        $this->assertTrue($subject->markUnread($user, $read));
        $this->get(NotificationService::class)->notify(new Notification(title: 'Merged', key: 'tests.key'), Recipients::users(10));

        $this->assertSame(2, $this->countRows());
        $this->assertSame(2, $subject->countUnread($user));
    }

    #[Test]
    public function allNotificationsCanBeMarkedRead(): void
    {
        $this->send('One', 10);
        $this->send('Two', 10);
        $this->send('Of another user', 3);
        $subject = $this->get(NotificationCenter::class);
        $user = $this->setUpBackendUser(10);

        $this->assertSame(2, $subject->markAllRead($user));
        $this->assertSame(0, $subject->countUnread($user));
        $this->assertSame(1, $subject->countUnread($this->setUpBackendUser(3)));
    }

    #[Test]
    public function notificationCanBeDeleted(): void
    {
        $uuid = $this->send('Title', 10);
        $subject = $this->get(NotificationCenter::class);

        $this->assertTrue($subject->delete($this->setUpBackendUser(10), $uuid));
        $this->assertSame(0, $this->countRows());
    }

    #[Test]
    public function readNotificationsCanBeDeleted(): void
    {
        $read = $this->send('Read', 10);
        $unread = $this->send('Unread', 10);
        $subject = $this->get(NotificationCenter::class);
        $user = $this->setUpBackendUser(10);
        $subject->markRead($user, $read);

        $this->assertSame(1, $subject->deleteRead($user));
        $this->assertSame([$unread], array_map(static fn($item) => $item->notification->uuid, $subject->list($user)->items));
    }

    #[Test]
    public function foreignNotificationsAreRefused(): void
    {
        $uuid = $this->send('Of another user', 3);
        $subject = $this->get(NotificationCenter::class);
        $user = $this->setUpBackendUser(10);

        $this->assertFalse($subject->markRead($user, $uuid));
        $this->assertFalse($subject->markUnread($user, $uuid));
        $this->assertFalse($subject->delete($user, $uuid));
        $this->assertNull($subject->open($user, $uuid));
        $this->assertSame(1, $this->countRows());
        $this->assertSame(0, $this->get(NotificationRepository::class)->findOneForUser($uuid, 3)?->readTime);
    }

    #[Test]
    public function administratorSeesOnlyOwnNotifications(): void
    {
        $this->send('Of an editor', 10);
        $subject = $this->get(NotificationCenter::class);

        $this->assertSame([], $subject->list($this->setUpBackendUser(1))->items);
    }

    #[Test]
    public function openingMarksReadAndReturnsTheTarget(): void
    {
        $uuid = $this->send('With action', 10, action: new BackendRouteAction('record_edit', ['edit' => ['pages' => [1 => 'edit']]]));
        $subject = $this->get(NotificationCenter::class);
        $user = $this->setUpBackendUser(10);

        $target = $subject->open($user, $uuid);

        $this->assertNotNull($target);
        $this->assertStringContainsString('/record/edit', (string)$target);
        $this->assertSame(0, $subject->countUnread($user));
    }

    #[Test]
    public function openingWithoutAvailableActionReturnsNothing(): void
    {
        $uuid = $this->send('Without action', 10);
        $subject = $this->get(NotificationCenter::class);

        $this->assertNull($subject->open($this->setUpBackendUser(10), $uuid));
    }

    private function send(string $title, int $userId, ?BackendRouteAction $action = null, string $key = '', ?int $occurred = null): string
    {
        [$uuid] = $this->get(NotificationService::class)->notify(
            new Notification(title: $title, action: $action, key: $key),
            Recipients::users($userId),
        );
        if ($occurred !== null) {
            $this->update($uuid, ['occurred' => $occurred]);
        }
        return $uuid;
    }

    /**
     * @param array<string, int> $values
     */
    private function update(string $uuid, array $values): void
    {
        $this->get(ConnectionPool::class)->getConnectionForTable('tx_notifications_notification')
            ->update('tx_notifications_notification', $values, ['uuid' => $uuid]);
    }

    private function countRows(): int
    {
        return $this->get(ConnectionPool::class)->getConnectionForTable('tx_notifications_notification')
            ->count('*', 'tx_notifications_notification', []);
    }
}
