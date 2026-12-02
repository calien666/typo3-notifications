# Notifications: developer guide

How extensions send notifications to backend users. Installation and settings are described in
[INTEGRATOR.md](INTEGRATOR.md).

## Sending a notification

Inject `Calien\Notifications\NotificationService` and call `notify()` with a notification and its recipients.
It works in every context: a backend request, a console command, a scheduler task or a message handler. No backend
user needs to be logged in.

```php
use Calien\Notifications\BackendRouteAction;
use Calien\Notifications\Notification;
use Calien\Notifications\NotificationService;
use Calien\Notifications\Recipients;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;

final readonly class ImportFinishedNotifier
{
    public function __construct(
        private NotificationService $notificationService,
    ) {}

    public function notify(int $backendUserUid, int $importUid, int $created, int $failed): void
    {
        $this->notificationService->notify(
            new Notification(
                title: 'my_extension.messages:import.finished.title',
                message: 'my_extension.messages:import.finished.message',
                arguments: [$created, $failed],
                severity: $failed > 0 ? ContextualFeedbackSeverity::WARNING : ContextualFeedbackSeverity::OK,
                action: new BackendRouteAction('my_import_log', ['import' => $importUid]),
                origin: 'my_extension.import',
            ),
            Recipients::users($backendUserUid),
        );
    }
}
```

`notify()` returns the uuids of the stored notifications, one per recipient. It returns an empty list when no
recipient is active, or a listener stopped the sending.

## The notification

| Argument | Default | Meaning |
| :--- | :--- | :--- |
| `title` | required | Label reference (`LLL:EXT:…` or `domain.resource:identifier`) or plain text. Must not be empty. |
| `message` | `''` | Label reference or plain text. |
| `arguments` | `[]` | Scalar values for the placeholders of title and message: a list for sprintf placeholders (`%d`, `%1$s`), a map for ICU placeholders (`{count}`). |
| `severity` | `ContextualFeedbackSeverity::INFO` | The severity of flash messages. |
| `action` | `null` | A `BackendRouteAction`: route identifier, route parameters and an optional label. |
| `origin` | `''` | Identifier of the sender, at most 100 characters. |
| `key` | `''` | Deduplication key, at most 100 characters. |
| `lifetime` | `null` | Seconds the notification is kept after its last occurrence; `null` uses the configured lifetime. |

Title and message are stored untranslated, and translated when they are displayed, into the language of the user
who reads them. Text that is no label reference is shown as it is.

An invalid notification throws an exception extending `Calien\Notifications\Exception\NotificationException`, and
nothing is stored.

## Repeated notifications: the key

A sender that can repeat itself, such as a task failing every five minutes, passes a `key`. When the recipient
still has an unread notification with the same key, no new notification is stored. The unread one is updated
instead:

- title, message, arguments, severity, action and origin are replaced by those of the latest occurrence,
- the occurrences are counted, and the time of the last one is recorded; the time of the first one is kept,
- the lifetime is counted from the last occurrence,
- no new toast is shown, unless the new severity is higher than the stored one.

Once the user has read or deleted the notification, the next occurrence creates a new one. Keys are compared per
recipient, and also hold when several processes send the same key at the same time. Choose a key that names what
happened, not when, for example `my_extension.api_unreachable` or `my_extension.import.42`.

`notify()` returns the uuid of the updated notification for a merged recipient.

## Recipients

| Recipients | Resolved to |
| :--- | :--- |
| `Recipients::users(3, 5)` | The backend users with these uids. |
| `Recipients::groups(2)` | The members of these backend user groups, including the members of every group that has one of them as a subgroup. |
| `Recipients::administrators()` | All administrators. |

Combine them with `with()`, for example `Recipients::users(3)->with(Recipients::groups(2))`. Recipients are
resolved when the notification is sent: each active user gets one notification with its own read state, even when
named several times. Disabled and deleted users, and users outside their start and end time, are skipped. A user
who joins a group later does not get earlier notifications.

Recipients are addressed by uid only. A sender that has a username or an e-mail address resolves it to the uid
itself.

## Event: modify or stop a sending

`Calien\Notifications\Event\BeforeNotificationIsSentEvent` is dispatched once per sending, before anything is
stored. A listener can replace the notification or the recipients, or stop the sending:

```php
use Calien\Notifications\Event\BeforeNotificationIsSentEvent;
use Calien\Notifications\Recipients;
use TYPO3\CMS\Core\Attribute\AsEventListener;

#[AsEventListener('my-extension/copy-import-notifications')]
final readonly class CopyImportNotifications
{
    public function __invoke(BeforeNotificationIsSentEvent $event): void
    {
        if ($event->getNotification()->origin !== 'my_extension.import') {
            return;
        }
        $event->setRecipients($event->getRecipients()->with(Recipients::groups(7)));
    }
}
```
