<?php

declare(strict_types=1);

namespace Calien\Notifications\Center;

use Calien\Notifications\Exception\InvalidCursorException;
use Calien\Notifications\NotificationRepository;
use Calien\Notifications\Rendering\ActionResolver;
use Calien\Notifications\Rendering\NotificationRenderer;
use Calien\Notifications\StoredNotification;
use Psr\Clock\ClockInterface;
use Psr\Http\Message\UriInterface;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;

/**
 * What a backend user does in the notification center: list, count, mark and delete their own notifications,
 * and open the action of one. Every operation is limited to the user's own notifications that have not expired.
 */
#[Autoconfigure(public: true)]
final readonly class NotificationCenter
{
    public const int DEFAULT_PAGE_SIZE = 20;

    public function __construct(
        private NotificationRepository $notificationRepository,
        private NotificationRenderer $notificationRenderer,
        private ActionResolver $actionResolver,
        private UriBuilder $uriBuilder,
        private ClockInterface $clock,
    ) {}

    /**
     * @param string|null $cursor The next cursor of the previous page
     */
    public function list(BackendUserAuthentication $user, ?string $cursor = null, int $limit = self::DEFAULT_PAGE_SIZE): NotificationPage
    {
        $userId = $this->userId($user);
        $now = $this->now();
        $after = $cursor === null ? null : $this->notificationRepository->findOneForUser($this->uuidFromCursor($cursor), $userId);
        if ($cursor !== null && $after === null) {
            throw new InvalidCursorException('The cursor points to no notification of the user.', 1796204953);
        }
        $notifications = $this->notificationRepository->findPage($userId, $now, $limit + 1, $after);
        $hasMore = count($notifications) > $limit;
        $notifications = array_slice($notifications, 0, $limit);
        $items = [];
        foreach ($notifications as $notification) {
            $rendered = $this->notificationRenderer->render($notification, $user);
            $actionUri = $rendered->hasAction
                ? $this->uriBuilder->buildUriFromRoute('notifications_open', ['uuid' => $notification->uuid])
                : null;
            $items[] = new NotificationListItem($rendered, $actionUri);
        }
        $last = end($notifications);
        return new NotificationPage(
            $items,
            $hasMore && $last instanceof StoredNotification ? $last->uuid : null,
            $this->notificationRepository->countUnread($userId, $now),
        );
    }

    public function countUnread(BackendUserAuthentication $user): int
    {
        return $this->notificationRepository->countUnread($this->userId($user), $this->now());
    }

    /**
     * @return bool Whether the notification exists for the user
     */
    public function markRead(BackendUserAuthentication $user, string $uuid): bool
    {
        if ($this->notificationRepository->findOneForUser($uuid, $this->userId($user)) === null) {
            return false;
        }
        $this->notificationRepository->markRead($this->userId($user), $uuid, $this->now());
        return true;
    }

    /**
     * @return bool Whether the notification exists for the user
     */
    public function markUnread(BackendUserAuthentication $user, string $uuid): bool
    {
        return $this->notificationRepository->markUnread($this->userId($user), $uuid);
    }

    /**
     * @return int The number of notifications marked read
     */
    public function markAllRead(BackendUserAuthentication $user): int
    {
        return $this->notificationRepository->markRead($this->userId($user), null, $this->now());
    }

    /**
     * @return bool Whether the notification existed for the user
     */
    public function delete(BackendUserAuthentication $user, string $uuid): bool
    {
        return $this->notificationRepository->delete($this->userId($user), $uuid) === 1;
    }

    /**
     * @return int The number of deleted notifications
     */
    public function deleteRead(BackendUserAuthentication $user): int
    {
        return $this->notificationRepository->delete($this->userId($user), null);
    }

    /**
     * Marks the notification read and returns the target of its action, built for the user.
     *
     * @return UriInterface|null Null when the notification does not exist for the user, or its action is not
     *                           available to the user
     */
    public function open(BackendUserAuthentication $user, string $uuid): ?UriInterface
    {
        $notification = $this->notificationRepository->findOneForUser($uuid, $this->userId($user));
        if ($notification === null) {
            return null;
        }
        $this->notificationRepository->markRead($notification->userId, $uuid, $this->now());
        if (!$this->actionResolver->isAvailable($notification->actionRoute, $user)) {
            return null;
        }
        return $this->uriBuilder->buildUriFromRoute($notification->actionRoute, $notification->actionParameters);
    }

    private function uuidFromCursor(string $cursor): string
    {
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $cursor) !== 1) {
            throw new InvalidCursorException('The cursor of the notification list is malformed.', 1796204990);
        }
        return $cursor;
    }

    private function userId(BackendUserAuthentication $user): int
    {
        return (int)($user->user['uid'] ?? 0);
    }

    private function now(): int
    {
        return $this->clock->now()->getTimestamp();
    }
}
