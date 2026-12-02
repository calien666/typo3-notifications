# Proposal

## Why

The TYPO3 backend has no way to tell a backend user something that lasts: flash messages and toasts are
transient and bound to the session of the current request, so console commands, scheduler tasks, message
handlers and other users' requests cannot reach a user at all. The concept in `Concept/README.md` proposes
persistent notifications as one channel for this. This change specifies them for the prototype extension, in a
shape that a TYPO3 core implementation can take over unchanged.

## What Changes

- A notification can be addressed to backend users, to the members of backend user groups or to all
  administrators, from any context: a backend request, the command line, a scheduler task or a message handler.
- Notifications are stored per recipient, independent of any session, with severity, title, message, optional
  action, origin and an optional deduplication key.
- Title and message are label references with arguments, translated into the language of the reading user when
  they are displayed. Plain text is shown as it is.
- A repeated notification with the same key updates the unread one instead of creating another.
- A new notification is announced once with a toast on the next backend request of its recipient.
- A notification center in the backend toolbar shows the unread count and lists the user's notifications, which
  the user marks read or deletes. The count updates without a page reload.
- Notifications expire and are removed by the table garbage collection task; notifications of deleted backend
  users are removed.
- Notifications are an addition: flash messages, toasts within a request, `sys_log`, e-mails and status displays
  stay unchanged.

Out of scope, as in concept sections 2, 14 and 15: frontend users, e-mail or push delivery, per-user
notification settings, live delivery without a request, workspace awareness, and sending notifications from
existing core features.

## Capabilities

### New Capabilities

- `notification-sending`: addressing notifications to backend users, groups or administrators from any context,
  and the validation and extension points of sending.
- `notification-content`: what a notification carries and how it is presented: severity, translatable title and
  message with arguments, action link, origin.
- `notification-deduplication`: merging repeated notifications with the same key into the unread one.
- `notification-delivery`: announcing new notifications with a toast and keeping the unread count current.
- `notification-center`: the toolbar item and list in which a user reads, marks and deletes their notifications.
- `notification-lifecycle`: expiry, removal and access protection of stored notifications.

### Modified Capabilities

None; this is the first change of the project.

## Impact

- New extension code for TYPO3 v15 only (PHP 8.5): a sending API, storage in a table without TCA, a backend
  middleware, a toolbar item, AJAX routes, a TypeScript web component, labels, and configuration of the table
  garbage collection task.
- The design maps every name of the extension 1:1 to the name a core implementation in EXT:backend would use.
- Depends on `typo3/cms-core` and `typo3/cms-backend`; integrates with `typo3/cms-scheduler` when it is
  installed, without requiring it.
- No change to existing core behaviour or data.
