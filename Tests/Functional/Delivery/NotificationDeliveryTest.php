<?php

declare(strict_types=1);

namespace Calien\Notifications\Tests\Functional\Delivery;

use Calien\Notifications\Middleware\NotificationDelivery;
use Calien\Notifications\Notification;
use Calien\Notifications\NotificationRepository;
use Calien\Notifications\NotificationService;
use Calien\Notifications\Recipients;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Backend\Routing\Route;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Messaging\FlashMessage;
use TYPO3\CMS\Core\Messaging\FlashMessageQueue;
use TYPO3\CMS\Core\Messaging\FlashMessageService;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class NotificationDeliveryTest extends FunctionalTestCase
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
    public function newNotificationIsAnnouncedWithAToast(): void
    {
        [$uuid] = $this->send(new Notification(title: 'Import finished', message: 'All done', severity: ContextualFeedbackSeverity::WARNING), 10);
        $this->setUpBackendUser(10);

        $response = $this->process($this->request(false));

        $this->assertSame(204, $response->getStatusCode());
        $toasts = $this->toasts();
        $this->assertCount(1, $toasts);
        $this->assertSame('Import finished', $toasts[0]->getTitle());
        $this->assertSame('All done', $toasts[0]->getMessage());
        $this->assertSame(ContextualFeedbackSeverity::WARNING, $toasts[0]->getSeverity());
        $this->assertGreaterThan(0, $this->get(NotificationRepository::class)->findOneForUser($uuid, 10)?->delivered);
    }

    #[Test]
    public function notificationIsAnnouncedOnce(): void
    {
        $this->send(new Notification(title: 'Title'), 10);
        $this->setUpBackendUser(10);

        $this->process($this->request(false));
        $this->toasts();
        $this->process($this->request(false));

        $this->assertSame([], $this->toasts());
    }

    #[Test]
    public function ajaxRequestsDoNotAnnounce(): void
    {
        [$uuid] = $this->send(new Notification(title: 'Title'), 10);
        $this->setUpBackendUser(10);

        $this->process($this->request(true));

        $this->assertSame([], $this->toasts());
        $this->assertSame(0, $this->get(NotificationRepository::class)->findOneForUser($uuid, 10)?->delivered);
    }

    #[Test]
    public function requestsWithoutBackendUserAreLeftAlone(): void
    {
        $this->send(new Notification(title: 'Title'), 10);

        $response = $this->process($this->request(false));

        $this->assertSame(204, $response->getStatusCode());
        $this->assertSame(1, $this->countUndelivered());
    }

    #[Test]
    public function onlyNewNotificationsOfTheUserAreAnnounced(): void
    {
        [$read] = $this->send(new Notification(title: 'Read'), 10);
        [$expired] = $this->send(new Notification(title: 'Expired'), 10);
        $this->send(new Notification(title: 'Of another user'), 3);
        $this->send(new Notification(title: 'New'), 10);
        $connection = $this->get(ConnectionPool::class)->getConnectionForTable('tx_notifications_notification');
        $connection->update('tx_notifications_notification', ['read_time' => 1000], ['uuid' => $read]);
        $connection->update('tx_notifications_notification', ['expires' => 1000], ['uuid' => $expired]);
        $this->setUpBackendUser(10);

        $this->process($this->request(false));

        $this->assertSame(['New'], array_map(static fn(FlashMessage $toast): string => $toast->getTitle(), $this->toasts()));
    }

    #[Test]
    public function manyNotificationsAreSummarized(): void
    {
        for ($i = 1; $i <= 8; $i++) {
            [$uuid] = $this->send(new Notification(title: 'Notification ' . $i), 10);
            $this->get(ConnectionPool::class)->getConnectionForTable('tx_notifications_notification')
                ->update('tx_notifications_notification', ['occurred' => 1000 + $i], ['uuid' => $uuid]);
        }
        $this->setUpBackendUser(10);

        $this->process($this->request(false));

        $titles = array_map(static fn(FlashMessage $toast): string => $toast->getTitle(), $this->toasts());
        $this->assertSame(
            ['Notification 8', 'Notification 7', 'Notification 6', 'Notification 5', 'Notification 4', 'Notifications'],
            $titles
        );
        $this->assertSame(0, $this->countUndelivered());
    }

    #[Test]
    public function summaryNamesTheNumberOfRemainingNotifications(): void
    {
        for ($i = 1; $i <= 8; $i++) {
            $this->send(new Notification(title: 'Notification ' . $i), 10);
        }
        $this->setUpBackendUser(10);

        $this->process($this->request(false));

        $toasts = $this->toasts();
        $this->assertCount(6, $toasts);
        $this->assertStringContainsString('3 more', $toasts[5]->getMessage());
    }

    #[Test]
    public function deliveryCanBeClaimedOnlyOnce(): void
    {
        [$uuid] = $this->send(new Notification(title: 'Title'), 10);
        $repository = $this->get(NotificationRepository::class);

        $this->assertTrue($repository->claimDelivery($uuid, 2000));
        $this->assertFalse($repository->claimDelivery($uuid, 2001));
    }

    #[Test]
    public function sendingToTheCurrentUserSignalsTheNotificationCenter(): void
    {
        $this->setUpBackendUser(3);
        // Update signals are skipped on the command line, which a functional test runs on
        $this->initializeEnvironment(false);

        try {
            $this->send(new Notification(title: 'Title'), 3);
        } finally {
            $this->initializeEnvironment(true);
        }

        $this->assertStringContainsString('typo3:notification-center:update', implode('', array_map('strval', BackendUtility::getUpdateSignalDetails()['html'])));
    }

    #[Test]
    public function sendingToAnotherUserDoesNotSignal(): void
    {
        $this->setUpBackendUser(3);
        $this->initializeEnvironment(false);

        try {
            $this->send(new Notification(title: 'Title'), 10);
        } finally {
            $this->initializeEnvironment(true);
        }

        $this->assertSame([], BackendUtility::getUpdateSignalDetails()['html']);
    }

    private function initializeEnvironment(bool $cli): void
    {
        Environment::initialize(
            Environment::getContext(),
            $cli,
            Environment::isComposerMode(),
            Environment::getProjectPath(),
            Environment::getPublicPath(),
            Environment::getVarPath(),
            Environment::getConfigPath(),
            Environment::getCurrentScript(),
            Environment::isWindows() ? 'WINDOWS' : 'UNIX'
        );
    }

    /**
     * @return list<string>
     */
    private function send(Notification $notification, int $userId): array
    {
        return $this->get(NotificationService::class)->notify($notification, Recipients::users($userId));
    }

    private function request(bool $ajax): ServerRequestInterface
    {
        return new ServerRequest('https://localhost/typo3/module/web/layout')
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE)
            ->withAttribute('route', new Route('/module/web/layout', ['ajax' => $ajax]));
    }

    private function process(ServerRequestInterface $request): ResponseInterface
    {
        $handler = new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response(null, 204);
            }
        };
        return $this->get(NotificationDelivery::class)->process($request, $handler);
    }

    /**
     * @return list<FlashMessage>
     */
    private function toasts(): array
    {
        return array_values($this->get(FlashMessageService::class)
            ->getMessageQueueByIdentifier(FlashMessageQueue::NOTIFICATION_QUEUE)
            ->getAllMessagesAndFlush());
    }

    private function countUndelivered(): int
    {
        return $this->get(ConnectionPool::class)->getConnectionForTable('tx_notifications_notification')
            ->count('*', 'tx_notifications_notification', ['delivered' => 0]);
    }
}
