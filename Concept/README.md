# Concept: Notifications for TYPO3 backend users

> **Status:** draft, to be discussed with the TYPO3 Feature Unit.
> Background: Forge [#111694](https://forge.typo3.org/issues/111694),
> review of [change 98259](https://review.typo3.org/c/Packages/TYPO3.CMS/+/98259).

## 1. Problem

The backend has no general way to tell a user something that lasts. Flash messages and the notification toasts
are transient feedback. Logs such as `sys_log` record what happened, but tell nobody about it. The core and
extensions each solve the rest on their own: the System Information item, e-mails, or tables and modules of
their own. This concept proposes notifications as the one channel for that, used by the core and by extensions
alike, from any context. They are added on top of logging, as a more visible level, and replace no log.

The gap is most visible outside a request. Flash messages and backend notifications are made for the backend
user of the current request.
`FlashMessageQueue` keeps session messages in the session of that user, which it takes from
`$GLOBALS['BE_USER']`. This works for feedback within a request. Code that has to tell a user something from
outside that user's request has no way to do it:

- console commands and scheduler tasks, which run as `_cli_` without a backend session,
- handlers of the message bus (Symfony Messenger, [#97700](https://forge.typo3.org/issues/97700)), running in
  a worker,
- other work started by a user and finished later: an import, a file conversion, a long-running DataHandler
  operation handed to a queue.

When such work is done or has failed, the user who started it gets no feedback in the backend. A `sys_log`
entry records it, but only someone who goes looking will find it. Extensions fall back to e-mails, or tables
and modules of their own.

Delivering a flash message later, as the first patch did, solves only half of it. A toast disappears after a
few seconds, so the result of a task that ran for an hour is gone after one look. The user needs a place to
read it again.

## 2. Goals and non-goals

Goals:

- Notifications are the common channel for messages to backend users, used by the core and by extensions.
- Any code can address a notification to a backend user: within a request, to the current user or to someone
  else, and from the CLI or a worker without a backend user in context.
- The user sees new notifications in the backend, and can read them again later in a notification center in
  the toolbar. The notification center is part of the proposal, not an add-on left to extensions.
- Notifications are translated into the language of the receiving user.
- The API is small enough for an extension to adopt it with a few lines.

Non-goals for a first version:

- notifications for frontend users,
- e-mail, push or chat delivery,
- per-user settings for which notifications to receive,
- replacing flash messages for immediate feedback such as "Record saved" — they stay as they are.

## 3. Terms

| Term | Meaning |
| :--- | :--- |
| Flash message | Transient feedback within the current request or the next one. Unchanged by this concept. |
| Notification | A stored message to one recipient, with a lifecycle. Persists until read, deleted or expired. |
| Toast | The popup the backend already shows for notifications. One way to display a notification. |
| Notification center | A toolbar item with a list, where a user sees, reads and deletes their notifications. |

The answer to "flash message or notification?" from the review: a **notification** is the stored thing, a toast
is how a new one is announced. Flash messages are not stored, and do not become persistent.

## 4. Use cases

1. **Asynchronous import.** An editor starts an import in a backend module. The module dispatches a message to
   the bus and returns at once. The handler runs in a worker and, when done, notifies the editor: "Import
   finished: 120 records created, 3 failed", with a link to the import log. The editor sees a toast with the
   next click, and the entry stays in the notification center.
2. **Scheduler task.** A nightly task fails to reach an external API. It logs the error to `sys_log` as before,
   and also notifies the members of a group, so that someone actually sees it.
3. **Workspace stage change.** An editor sends changes in a workspace to the next stage. Today the core informs
   the responsible users of that stage by e-mail only (`StageChangeNotification`, configured through
   `tx_workspaces.emails.*` in TSconfig). They also get a notification with a link to the changes and the
   preview, and see it in the backend where they will act on it. The e-mail is still sent.
4. **Extension update information.** An extension tells administrators about a required follow-up action after
   an update.
5. **Within a request, to the current user.** A module starts a long batch operation synchronously and reports
   the result as a notification, so the summary stays readable after the toast is gone.

<!-- @todo collect more use cases from the community, especially ones that contradict the model below. -->

## 5. Model

A notification has:

| Field | Purpose |
| :--- | :--- |
| Recipient | The backend user it is addressed to (see section 7 for groups). |
| Severity | The `ContextualFeedbackSeverity` of flash messages: notice, info, ok, warning, error. |
| Title, message | Label references or plain text, with arguments (see section 8). |
| Action | Optional link to a backend route with parameters (see 5.2). |
| Origin | Optional identifier of the sender, e.g. `scheduler`, `my_extension.import`. Groups and filters. |
| Key | Optional deduplication key chosen by the sender, e.g. `my_extension.api_unreachable` (see 5.1). |
| Occurrences | How often it was sent under its key while unread. 1 without a key. |
| Created | When it was first sent. |
| Last occurred | When it was last sent under its key. Equal to "created" without a key. |
| Delivered | When it was first announced as a toast. Empty until then. |
| Read | When the user opened or marked it. Empty while unread. |
| Expires | When it is removed, read or not. |

State follows from the timestamps: new (not delivered), unread (delivered, not read), read.

### 5.1 Deduplication

A task failing every five minutes must not create hundreds of entries. A sender that can repeat itself passes a
key. When a notification with the same key is sent to a recipient who still has an unread one with that key:

- no new entry is created; the existing one gets the latest title, message, arguments, severity and action,
  its occurrences are counted up, and "last occurred" is set,
- no new toast is shown, as the user has already been told; the notification center shows the count,
  e.g. "API unreachable (12×), last at 09:35",
- the expiry is counted from the last occurrence.

Once the user has read or deleted it, the next occurrence creates a new notification, with a toast again.
Without a key, every call creates a notification of its own. The key applies per recipient, so a group
notification (section 7) is deduplicated for each member separately.

A raised severity is new information: when the new occurrence has a higher severity than the stored one (e.g. a
warning becomes an error), the notification is announced with a toast again. The same or a lower severity stays
silent.

### 5.2 Action

The action is a backend route: its identifier and parameters are stored, and the URL is built when the
notification is displayed, so it carries a valid token for the reading user. Any registered backend route
works, a module of the core as well as a route of an extension, e.g. to edit a record, open a log or download
a file the extension serves itself. No other kind of action is planned; whatever an extension needs, it adds
as a route of its own. When the route no longer exists, e.g. because its extension was removed, the
notification is shown without the action.

Notifications are not workspace aware. A notification about changes in a workspace links there with a regular
action, as opening a workspace is a backend route with parameters as well.

## 6. Sending

A service, usable from a request, the CLI and a worker alike:

```php
$this->notificationService->notify(
    Notification::create(
        recipient: $backendUserUid,
        title: 'LLL:EXT:my_extension/Resources/Private/Language/locallang.xlf:import.finished.title',
        message: 'LLL:EXT:my_extension/Resources/Private/Language/locallang.xlf:import.finished.message',
        arguments: [120, 3],
        severity: ContextualFeedbackSeverity::OK,
        action: new BackendRouteAction('my_import_log', ['import' => $importUid]),
        origin: 'my_extension.import',
        key: 'my_extension.import.' . $importUid,
    )
);
```

The same call works in a backend request and in a CLI command or worker: the sender needs no backend user and
no session. A PSR-14 event before storing lets extensions modify, redirect or drop a notification.

## 7. Recipients

- **A single backend user** is the base case.
- **A group or all administrators** are resolved into one notification per user when it is sent, so each user
  has their own read state. Members who join the group later do not get older notifications.
- Disabled and deleted users get nothing, and their notifications are removed (see section 10).
- Recipients are addressed by uid, not by username. Users from LDAP or another directory have a regular
  backend user with a uid as well, and a sender with a username in its configuration resolves it itself.

<!-- @todo decide whether a shared read state ("someone has taken care of it") is needed for groups. -->

## 8. Language

The sender runs in a different language than the receiver, or without a user at all. Title and message are
stored as label references with arguments and translated when they are displayed, into the language of the
user who reads them. The arguments fill `sprintf()` placeholders, positional ones included, or ICU
placeholders. Text that is no label reference is shown as it is.

## 9. Display

- **Toast:** with the next backend request of the recipient (not an AJAX request), new notifications are put
  into the user's notification queue and shown by the existing rendering. They are marked as delivered in the
  same step, so a notification is announced once, even with several sessions or parallel requests.
- **Notification center:** a toolbar item next to the System Information item, with the number of unread
  notifications. It opens a list with title, message, time and action; the user marks entries read or deletes
  them. The System Information item keeps its own counts and messages.
- **Updating the badge** works the same way as for the System Information item:
  - Marking entries read or deleting them in the list updates the count at once.
  - A backend request that changes notifications of its own user (sends, reads or deletes one) sets an update
    signal through `BackendUtility::setUpdateSignal()`. With the next response, the toolbar item renders
    itself again. The log module uses this since TYPO3 v12: deleting log entries sets
    `updateSystemInformationMenu`, and the error count changes without a reload.
  - Update signals live in the session of the user who caused them, and are skipped on the CLI. A notification
    sent from the CLI, a worker or another user's request therefore reaches the badge through a periodic
    refresh, as the System Information item already re-renders itself every five minutes, or with the next
    page load.
- **Live delivery** with a shorter interval or server-sent events, including toasts without a page load, could
  follow later.

<!-- @todo UI sketch of the toolbar item and the list; check the accessibility of the badge. -->

## 10. Lifecycle and cleanup

- A notification expires after a configurable time, 30 days by default, read or not. The table garbage
  collection task removes expired ones.
- Notifications of deleted users are removed with the user.
- Notifications contain personal data in the sense of data protection laws, e.g. names of records a user
  worked on. Users can delete their own; the expiry ensures nothing is kept indefinitely.

## 11. Relation to existing features

| Feature | Relation |
| :--- | :--- |
| `FlashMessageQueue` | Unchanged, flash messages and their toasts included. Its notification queue is only used to show the toast of a new notification. |
| System Information toolbar item | Unchanged. Shows system state for administrators, not messages to a user. |
| `sys_log` | Unchanged, and still written. It records what happened; a notification is an additional, visible level addressed to a person, and may link to the log. |
| Message bus | The main sender: handlers notify the user who dispatched the message. |
| Workspaces | Stage change e-mails stay. A notification to the same recipients is an additional channel in the backend. |
| Dashboard | Unchanged. A widget listing the latest notifications is a follow-up idea, see section 15. |

## 12. Steps

1. This concept, discussed with the Feature Unit.
2. The prototype extension in this repository, implementing sections 5 to 10, including the notification
   center in the toolbar.
3. Feedback from real projects using the extension.
4. A core patch, based on the extension and on the decisions taken here.

## 13. Open questions

- Which messages of the core itself become notifications is for the core to decide, once the feature is
  accepted and its implementation starts. As input, [Candidates.md](Candidates.md) lists places in the
  TYPO3 v15 core where a notification could be added.

## 14. Deferred

Decisions left for after the prototype. Until then, the behaviour described above applies.

- Should the existing notification toasts within a request (`FlashMessageQueue::NOTIFICATION_QUEUE`) stay
  separate, or be optionally kept as notifications? For now, flash messages and their toasts stay as they are.

## 15. Follow-up ideas

Ideas beyond the first version, not part of the prototype.

- **Workspace change hint:** when an action leads into a workspace other than the one the user is working in,
  the user is told that following the link changes their workspace.
- **E-mail recipients as backend users:** where the core names recipients by e-mail address (e.g. the link
  validator task, the system status task, `BE.warning_email_addr`), two steps are possible:
  - Match an address to the backend user with that e-mail address, so that user gets the notification as well.
  - Replace address settings by settings naming backend users or groups. The e-mail is then sent to the address
    in the user's record, so recipients are maintained in one place for both channels.
- **Dashboard widget:** a widget listing the latest notifications of the current user, with settings for the
  number shown and for unread ones only, for users who start on the dashboard. Drafted as the OpenSpec change
  [`add-notifications-dashboard-widget`](../openspec/changes/add-notifications-dashboard-widget/).
