<?php

declare(strict_types=1);

namespace Calien\Notifications\Controller;

use Calien\Notifications\Center\NotificationCenter;
use Calien\Notifications\Center\NotificationListItem;
use Calien\Notifications\Exception\InvalidCursorException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Http\Response;

/**
 * Endpoints of the notification center: the AJAX routes of its list, and the route opening an action.
 */
#[AsController]
final readonly class NotificationController
{
    public function __construct(
        private NotificationCenter $notificationCenter,
    ) {}

    public function listAction(ServerRequestInterface $request): ResponseInterface
    {
        $cursor = $request->getQueryParams()['cursor'] ?? null;
        try {
            $page = $this->notificationCenter->list($this->getBackendUser(), is_string($cursor) && $cursor !== '' ? $cursor : null);
        } catch (InvalidCursorException) {
            return new JsonResponse(['error' => 'invalid cursor'], 400);
        }
        return new JsonResponse([
            'notifications' => array_map($this->serialize(...), $page->items),
            'next' => $page->nextCursor,
            'unread' => $page->unread,
        ]);
    }

    public function countAction(ServerRequestInterface $request): ResponseInterface
    {
        return $this->unreadResponse();
    }

    /**
     * Marks one notification read (`uuid`, `read=1`) or unread (`uuid`, `read=0`), or all read (`all=1`).
     */
    public function markAction(ServerRequestInterface $request): ResponseInterface
    {
        $body = (array)$request->getParsedBody();
        $user = $this->getBackendUser();
        if (($body['all'] ?? '') === '1') {
            $this->notificationCenter->markAllRead($user);
            return $this->unreadResponse();
        }
        $uuid = $body['uuid'] ?? '';
        if (!is_string($uuid) || $uuid === '') {
            return new JsonResponse(['error' => 'missing uuid'], 400);
        }
        $found = ($body['read'] ?? '1') === '0'
            ? $this->notificationCenter->markUnread($user, $uuid)
            : $this->notificationCenter->markRead($user, $uuid);
        return $found ? $this->unreadResponse() : new JsonResponse(['error' => 'not found'], 404);
    }

    /**
     * Deletes one notification (`uuid`) or all read ones (`read=1`).
     */
    public function deleteAction(ServerRequestInterface $request): ResponseInterface
    {
        $body = (array)$request->getParsedBody();
        $user = $this->getBackendUser();
        if (($body['read'] ?? '') === '1') {
            $this->notificationCenter->deleteRead($user);
            return $this->unreadResponse();
        }
        $uuid = $body['uuid'] ?? '';
        if (!is_string($uuid) || $uuid === '') {
            return new JsonResponse(['error' => 'missing uuid'], 400);
        }
        return $this->notificationCenter->delete($user, $uuid)
            ? $this->unreadResponse()
            : new JsonResponse(['error' => 'not found'], 404);
    }

    /**
     * Marks the notification read and redirects to its action.
     */
    public function openAction(ServerRequestInterface $request): ResponseInterface
    {
        $uuid = $request->getQueryParams()['uuid'] ?? '';
        $target = is_string($uuid) && $uuid !== '' ? $this->notificationCenter->open($this->getBackendUser(), $uuid) : null;
        if ($target === null) {
            return new Response(null, 404);
        }
        return new RedirectResponse($target, 303);
    }

    private function unreadResponse(): ResponseInterface
    {
        return new JsonResponse(['unread' => $this->notificationCenter->countUnread($this->getBackendUser())]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(NotificationListItem $item): array
    {
        $notification = $item->notification;
        return [
            'uuid' => $notification->uuid,
            'severity' => strtolower($notification->severity->name),
            'title' => $notification->title,
            'message' => $notification->message,
            'origin' => $notification->origin,
            'occurrences' => $notification->occurrences,
            'created' => $notification->created,
            'occurred' => $notification->occurred,
            'read' => $notification->read,
            'action' => $item->actionUri === null ? null : [
                'href' => (string)$item->actionUri,
                'label' => $notification->actionLabel,
            ],
        ];
    }

    private function getBackendUser(): BackendUserAuthentication
    {
        return $GLOBALS['BE_USER'];
    }
}
