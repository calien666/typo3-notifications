<?php

declare(strict_types=1);

namespace Calien\NotificationsTestHelper\Middleware;

use Calien\Notifications\BackendRouteAction;
use Calien\Notifications\Notification;
use Calien\Notifications\NotificationService;
use Calien\Notifications\Recipients;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;

/**
 * Sends a notification to backend users given by username on POST /typo3/notifications-test-helper/send, as a sender without a backend user would, and
 * removes all notifications on POST /typo3/notifications-test-helper/reset. Requests must carry the per-instance
 * secret written by Build/Scripts/setupAcceptanceComposer.sh.
 */
#[Autoconfigure(public: true)]
final readonly class SendNotification implements MiddlewareInterface
{
    public function __construct(
        private NotificationService $notificationService,
        private ConnectionPool $connectionPool,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $path = $request->getUri()->getPath();
        $isSend = str_ends_with($path, '/notifications-test-helper/send');
        $isReset = str_ends_with($path, '/notifications-test-helper/reset');
        if ($request->getMethod() !== 'POST' || (!$isSend && !$isReset)) {
            return $handler->handle($request);
        }
        $secretFile = Environment::getVarPath() . '/transient/notifications-test-helper.secret';
        $secret = is_file($secretFile) ? trim((string)file_get_contents($secretFile)) : '';
        if ($secret === '' || !hash_equals($secret, $request->getHeaderLine('X-Notifications-Test-Helper-Secret'))) {
            return new JsonResponse(['error' => 'forbidden'], 403);
        }
        if ($isReset) {
            $this->connectionPool->getConnectionForTable('tx_notifications_notification')->truncate('tx_notifications_notification');
            return new JsonResponse(['reset' => true]);
        }
        $data = json_decode((string)$request->getBody(), true, 16, JSON_THROW_ON_ERROR);
        $action = isset($data['action']) ? new BackendRouteAction((string)$data['action']) : null;
        $uuids = $this->notificationService->notify(
            new Notification(
                title: (string)$data['title'],
                message: (string)($data['message'] ?? ''),
                severity: constant(ContextualFeedbackSeverity::class . '::' . strtoupper((string)($data['severity'] ?? 'info'))),
                action: $action,
                key: (string)($data['key'] ?? ''),
            ),
            Recipients::users(...array_map($this->uidOfUsername(...), (array)$data['users'])),
        );
        return new JsonResponse(['uuids' => $uuids]);
    }

    private function uidOfUsername(mixed $username): int
    {
        $uid = $this->connectionPool->getConnectionForTable('be_users')
            ->select(['uid'], 'be_users', ['username' => (string)$username])
            ->fetchOne();
        return (int)$uid;
    }
}
