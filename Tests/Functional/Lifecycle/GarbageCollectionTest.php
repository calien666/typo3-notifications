<?php

declare(strict_types=1);

namespace Calien\Notifications\Tests\Functional\Lifecycle;

use Calien\Notifications\Notification;
use Calien\Notifications\NotificationService;
use Calien\Notifications\Recipients;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Scheduler\Task\TableGarbageCollectionTask;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class GarbageCollectionTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = [
        'scheduler',
    ];

    protected array $testExtensionsToLoad = [
        'calien/notifications',
    ];

    #[Test]
    public function tableGarbageCollectionRemovesExpiredNotifications(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/BackendUsers.csv');
        $service = $this->get(NotificationService::class);
        [$expired] = $service->notify(new Notification(title: 'Expired'), Recipients::users(3));
        [$current] = $service->notify(new Notification(title: 'Current'), Recipients::users(3));
        $connection = $this->get(ConnectionPool::class)->getConnectionForTable('tx_notifications_notification');
        $connection->update('tx_notifications_notification', ['expires' => 1000], ['uuid' => $expired]);
        // Scheduler tasks are not services; the scheduler itself creates them this way
        $task = GeneralUtility::makeInstance(TableGarbageCollectionTask::class);
        $task->setTaskParameters(['table' => 'tx_notifications_notification']);

        $this->assertTrue($task->execute());

        $this->assertSame([$current], $connection->select(['uuid'], 'tx_notifications_notification')->fetchFirstColumn());
    }
}
