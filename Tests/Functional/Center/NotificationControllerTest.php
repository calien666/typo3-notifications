<?php

declare(strict_types=1);

namespace Calien\Notifications\Tests\Functional\Center;

use Calien\Notifications\BackendRouteAction;
use Calien\Notifications\Controller\NotificationController;
use Calien\Notifications\Notification;
use Calien\Notifications\NotificationService;
use Calien\Notifications\Recipients;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class NotificationControllerTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'calien/notifications',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/BackendUsers.csv');
        $this->setUpBackendUser(10);
    }

    #[Test]
    public function listReturnsTheNotificationsAsJson(): void
    {
        $uuid = $this->send(new Notification(
            title: 'Import finished: <b>done</b>',
            message: 'All records',
            severity: ContextualFeedbackSeverity::OK,
            action: new BackendRouteAction('record_edit'),
        ), 10);

        $data = $this->json($this->get(NotificationController::class)->listAction($this->request()));

        $this->assertSame(1, $data['unread']);
        $this->assertNull($data['next']);
        $item = $data['notifications'][0];
        $this->assertSame($uuid, $item['uuid']);
        $this->assertSame('ok', $item['severity']);
        $this->assertSame('Import finished: <b>done</b>', $item['title']);
        $this->assertSame('All records', $item['message']);
        $this->assertSame(1, $item['occurrences']);
        $this->assertFalse($item['read']);
        $this->assertIsInt($item['occurred']);
        $this->assertSame('Open', $item['action']['label']);
        $this->assertStringContainsString('/notifications/open', $item['action']['href']);
    }

    #[Test]
    public function notificationWithoutActionHasNoAction(): void
    {
        $this->send(new Notification(title: 'Title'), 10);

        $data = $this->json($this->get(NotificationController::class)->listAction($this->request()));

        $this->assertNull($data['notifications'][0]['action']);
    }

    #[Test]
    public function invalidCursorIsRejected(): void
    {
        $response = $this->get(NotificationController::class)->listAction($this->request(query: ['cursor' => 'garbage']));

        $this->assertSame(400, $response->getStatusCode());
    }

    #[Test]
    public function countReturnsTheUnreadNumber(): void
    {
        $this->send(new Notification(title: 'One'), 10);
        $this->send(new Notification(title: 'Two'), 10);

        $data = $this->json($this->get(NotificationController::class)->countAction($this->request()));

        $this->assertSame(['unread' => 2], $data);
    }

    #[Test]
    public function markReadAndUnreadReturnTheNewCount(): void
    {
        $uuid = $this->send(new Notification(title: 'Title'), 10);
        $subject = $this->get(NotificationController::class);

        $read = $this->json($subject->markAction($this->request(body: ['uuid' => $uuid, 'read' => '1'])));
        $unread = $this->json($subject->markAction($this->request(body: ['uuid' => $uuid, 'read' => '0'])));

        $this->assertSame(['unread' => 0], $read);
        $this->assertSame(['unread' => 1], $unread);
    }

    #[Test]
    public function markAllRead(): void
    {
        $this->send(new Notification(title: 'One'), 10);
        $this->send(new Notification(title: 'Two'), 10);

        $data = $this->json($this->get(NotificationController::class)->markAction($this->request(body: ['all' => '1'])));

        $this->assertSame(['unread' => 0], $data);
    }

    #[Test]
    public function deleteOneAndAllRead(): void
    {
        $one = $this->send(new Notification(title: 'One'), 10);
        $two = $this->send(new Notification(title: 'Two'), 10);
        $subject = $this->get(NotificationController::class);
        $subject->markAction($this->request(body: ['uuid' => $two, 'read' => '1']));

        $this->assertSame(['unread' => 0], $this->json($subject->deleteAction($this->request(body: ['uuid' => $one]))));
        $this->assertSame(['unread' => 0], $this->json($subject->deleteAction($this->request(body: ['read' => '1']))));
        $this->assertSame([], $this->json($subject->listAction($this->request()))['notifications']);
    }

    #[Test]
    public function foreignNotificationIsNotFound(): void
    {
        $uuid = $this->send(new Notification(title: 'Of another user'), 3);
        $subject = $this->get(NotificationController::class);

        $this->assertSame(404, $subject->markAction($this->request(body: ['uuid' => $uuid, 'read' => '1']))->getStatusCode());
        $this->assertSame(404, $subject->deleteAction($this->request(body: ['uuid' => $uuid]))->getStatusCode());
        $this->assertSame(404, $subject->openAction($this->request(query: ['uuid' => $uuid]))->getStatusCode());
    }

    #[Test]
    public function requestWithoutTargetIsRejected(): void
    {
        $subject = $this->get(NotificationController::class);

        $this->assertSame(400, $subject->markAction($this->request(body: []))->getStatusCode());
        $this->assertSame(400, $subject->deleteAction($this->request(body: []))->getStatusCode());
    }

    #[Test]
    public function openRedirectsToTheAction(): void
    {
        $uuid = $this->send(new Notification(title: 'Title', action: new BackendRouteAction('record_edit')), 10);

        $response = $this->get(NotificationController::class)->openAction($this->request(query: ['uuid' => $uuid]));

        $this->assertSame(303, $response->getStatusCode());
        $this->assertStringContainsString('/record/edit', $response->getHeaderLine('Location'));
    }

    private function send(Notification $notification, int $userId): string
    {
        return $this->get(NotificationService::class)->notify($notification, Recipients::users($userId))[0];
    }

    /**
     * @param array<string, string> $query
     * @param array<string, string>|null $body
     */
    private function request(array $query = [], ?array $body = null): ServerRequest
    {
        $request = new ServerRequest('https://localhost/typo3/ajax/notifications', $body === null ? 'GET' : 'POST')
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE)
            ->withQueryParams($query);
        return $body === null ? $request : $request->withParsedBody($body);
    }

    /**
     * @return array<string, mixed>
     */
    private function json(ResponseInterface $response): array
    {
        $this->assertSame(200, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($data);
        return $data;
    }
}
