<?php

declare(strict_types=1);

namespace Calien\Notifications\Tests\Functional\Lifecycle;

use Calien\Notifications\Notification;
use Calien\Notifications\NotificationService;
use Calien\Notifications\Recipients;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class DeletedUserTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'calien/notifications',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/BackendUsers.csv');
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($this->setUpBackendUser(1));
    }

    #[Test]
    public function notificationsOfADeletedUserAreRemoved(): void
    {
        $this->get(NotificationService::class)->notify(new Notification(title: 'Title'), Recipients::users(3, 10));
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start([], ['be_users' => [10 => ['delete' => 1]]]);

        $dataHandler->process_cmdmap();

        $this->assertSame([], $dataHandler->errorLog);
        $userIds = $this->get(ConnectionPool::class)->getConnectionForTable('tx_notifications_notification')
            ->select(['userid'], 'tx_notifications_notification')->fetchFirstColumn();
        $this->assertSame([3], array_map(intval(...), $userIds));
    }
}
