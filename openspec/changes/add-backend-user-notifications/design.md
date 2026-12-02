# Design

## Context

See `proposal.md` for the motivation and the specs for the behaviour. The extension targets TYPO3 v15 only
(`typo3/cms-core` and `typo3/cms-backend` `15.0.x-dev`, PHP 8.5), and is meant to become a core patch later.
Every decision below therefore follows a pattern the v15 core already uses, and names its core counterpart.

The closest precedent is the bookmark management of EXT:backend (14.2, `Feature-108796`): a table without TCA in
`cms-core/ext_tables.sql` (`sys_be_shortcuts`), rows per backend user with a stored route and JSON arguments, a
readonly repository, service and controller in `TYPO3\CMS\Backend\Backend\Bookmark`, AJAX routes, a toolbar item
tagged `backend.toolbar.item`, a JavaScript store, and a voter deciding route access. The System Information
toolbar item is the precedent for the badge and its refresh.

## Goals / Non-Goals

**Goals:**

- A core implementation can take over the code by renaming, following the mapping table below.
- Only public or established core APIs are used; no XCLASS and no patch of the core.
- Correct on all four supported DBMS (MariaDB, MySQL, PostgreSQL, SQLite), also under concurrent senders.

**Non-Goals:**

- A backend module or FormEngine editing of notifications; they are not records editors maintain.
- Sending notifications from existing core features (see `Concept/Candidates.md`).
- Real-time delivery (WebSocket, server-sent events).

## Decisions

### D1 Names map 1:1 to a core implementation in EXT:backend

The extension uses its own names, so it cannot clash with the core. Each has exactly one core counterpart:

| Concern | Extension | Core (EXT:backend) |
| :--- | :--- | :--- |
| PHP namespace | `Calien\Notifications\` | `TYPO3\CMS\Backend\Notification\` |
| Table | `tx_notifications_notification` | `sys_notification` (in `cms-core/ext_tables.sql`, like `sys_be_shortcuts`) |
| AJAX routes | `notifications_list`, `notifications_count`, `notifications_mark`, `notifications_delete` | `notification_list`, `notification_count`, `notification_mark`, `notification_delete` |
| Backend route (open action) | `notifications_open` | `notification_open` |
| Middleware | `calien/notifications/delivery` | `typo3/cms-backend/notification-delivery` |
| JavaScript modules | `@calien/notifications/` | `@typo3/backend/notification/` |
| Web component | `calien-notification-center` | `typo3-backend-notification-center` |
| Update signal / JS event | `updateNotificationCenter` / `typo3:notification-center:update` | the same, as a `case` in `BackendUtility::getUpdateSignalDetails()` |
| Labels | `notifications.messages` | `backend.notifications` |
| Configuration | `$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['notifications']` | `$GLOBALS['TYPO3_CONF_VARS']['BE']['notifications']` |

Below the namespace root, the class structure is identical, so the move is a namespace replacement:

| Sub-namespace | Holds | In the core |
| :--- | :--- | :--- |
| (root) | `Notification`, `Recipients`, `BackendRouteAction`, `NotificationService`, `NotificationRepository`, `RecipientResolver`, `StoredNotification` | unchanged |
| `Center` | `NotificationCenter` and its page DTOs | unchanged |
| `Configuration` | configuration object and factory | reads `BE/notifications` instead of the extension configuration |
| `Controller` | AJAX and open-route endpoints | unchanged |
| `Delivery` | `NotificationAnnouncer`, `NotificationCenterSignal` | unchanged |
| `Event`, `Exception` | `BeforeNotificationIsSentEvent`, exceptions | unchanged |
| `Hook` | `UpdateSignalHook`, `DataHandlerHook` | replaced by a `case` in `BackendUtility::getUpdateSignalDetails()` and a direct call where DataHandler deletes a backend user |
| `Middleware`, `Rendering`, `ToolbarItems` | delivery middleware, renderer, toolbar item | unchanged | The core
`@typo3/backend/notification.js` is the existing toast module; the new modules live in a `notification/` folder
next to it and do not replace it.

### D2 Storage in a table without TCA

Notifications are private per user and never edited in FormEngine, so the table has no TCA and is declared in
`ext_tables.sql`, as core does for `sys_be_shortcuts`, `sys_http_report` and `sys_messenger_messages`:

| Column | Type | Meaning |
| :--- | :--- | :--- |
| `uuid` | `varchar(36)`, primary key | Identifier towards the browser; not guessable (lifecycle spec). |
| `userid` | `int unsigned` | Recipient, like `sys_be_shortcuts.userid`. |
| `severity` | `smallint` | Value of `ContextualFeedbackSeverity`. |
| `title`, `message` | `text` | Label references or plain text, untranslated. |
| `arguments` | `text` | JSON list or map of the arguments. |
| `action_route`, `action_arguments`, `action_label` | `varchar(255)`, `text`, `varchar(255)` | Action; arguments as JSON, as in `sys_be_shortcuts.arguments`. |
| `origin` | `varchar(100)` | Sender identifier. |
| `dedup_key` | `varchar(100)` | Deduplication key; empty without one. |
| `dedup_open` | `varchar(100)`, nullable | Equal to `dedup_key` while unread with a key, otherwise `NULL` (D4). |
| `occurrences` | `int unsigned` | Count of merged occurrences. |
| `created`, `occurred`, `delivered`, `read_time`, `expires` | `int unsigned` | Timestamps; 0 means not yet. |

Indexes: `(userid, read_time)` for count and list, a unique index `(userid, dedup_open)` for D4, and
`(expires)` for cleanup. `read` is avoided as a column name, as it is reserved in MySQL.

Alternative considered: a TCA table. Rejected: it would appear in the List module and the record history, invite
editing, and add access rules that a per-user private table does not need.

### D3 Sending API: value objects, one service, one event

- `Notification` is a `final readonly` value object with named arguments (title, message, arguments, severity,
  action, origin, key, lifetime). Validation happens in its constructor and throws dedicated exceptions with
  timestamp codes (sending spec, "Invalid notifications are rejected").
- `Recipients` is a `final readonly` value object with named constructors `users(int ...$uids)`,
  `groups(int ...$uids)` and `administrators()`, combinable. Only uids exist in the API.
- `BackendRouteAction` holds route identifier, parameters and an optional label.
- `NotificationService::notify(Notification, Recipients): list<string>` is the single entry point, stateless,
  usable without a backend user. It dispatches `BeforeNotificationIsSentEvent` (stoppable; notification and
  recipients replaceable), resolves recipients, and stores one row per recipient. It returns the uuids.
- Groups are resolved with `TYPO3\CMS\Core\Authentication\GroupResolver::findAllUsersInGroups()`, which also
  finds members through groups that include the group as a subgroup, and applies the enable-field restrictions
  of `be_users` (disabled, start and end time, deleted). Administrators are read with the same restrictions.
  Recipients are de-duplicated by uid before storing.

Alternative considered: a fluent builder. Rejected: named arguments of a readonly object are the current core
style (e.g. `StageChangeMessage`), and an object is complete and valid once constructed.

### D4 Deduplication through a unique index

`dedup_open` holds the key while the notification is unread and `NULL` otherwise. The unique index
`(userid, dedup_open)` permits any number of `NULL` values on all four DBMS, so it enforces "at most one unread
notification per user and key" in the database, independent of the process.

Sending with a key inserts first. On `Doctrine\DBAL\Exception\UniqueConstraintViolationException` it updates the
existing unread row instead: content, `occurrences = occurrences + 1` as an SQL expression, `occurred`, `expires`,
and `delivered = 0` only if the new severity is higher than the stored one. Marking read or deleting sets
`dedup_open` to `NULL`. Marking unread again restores `dedup_open` only if no other unread notification has the
key; on a violation it stays `NULL`, so the row is unread but no longer a merge target.

Alternative considered: select, then insert or update in a transaction. Rejected: it needs locking that differs
per DBMS, and two workers can still both insert.

### D5 Delivery in a backend middleware, claimed by a conditional update

The middleware `calien/notifications/delivery` runs after `typo3/cms-backend/authentication`. It does nothing
without a backend user and for routes with the option `ajax`, like `BackendUserAuthenticator` and
`RequestHandler` decide AJAX requests. For each new notification of the user it runs
`UPDATE … SET delivered = now WHERE uuid = ? AND delivered = 0`. Only when one row was affected, it enqueues a
`FlashMessage` with `storeInSession: true` into `FlashMessageQueue::NOTIFICATION_QUEUE`. The existing rendering in
`ModuleTemplate` and `BackendController` shows it as a toast. The conditional update guarantees a single
announcement across sessions and parallel requests (delivery spec).

The toast's texts are translated with a `LanguageService` from
`LanguageServiceFactory::createFromUserPreferences()` for the authenticated user.

At most five notifications are announced with a toast each, the most recent first; the remaining ones are claimed
as well and summarized in one toast (delivery spec). The middleware itself only hands the authenticated user to a
stateless announcer service, which holds the logic and is tested directly.

### D6 Translation with `LanguageService::label()`

Title and message are rendered with `LanguageService::label($reference, $arguments, default: $reference)`. It
accepts both notations (`LLL:EXT:` and translation domains, `Feature-93334`), applies sprintf or ICU arguments,
and returns the default when the reference does not resolve. Plain text such as `Import finished: 120` therefore
comes back unchanged (content spec). Escaping is left to the output: Fluid and Lit escape by default; no
`format.raw` and no `unsafeHTML`.

A sprintf label whose placeholders the arguments do not fill makes `label()` throw a `\ValueError`; the renderer
then shows the label without arguments, so one faulty sender cannot break the whole list.

The extension's own labels use the translation domain notation (`notifications.messages:…`), as the core does since
14.0, in PHP, `ext_conf_template.txt`, templates and JavaScript. `LLL:EXT:` remains for test fixtures outside
`Resources/Private/Language/`, and as a notation senders may still use.

### D7 Toolbar item, AJAX controller and web component

- `NotificationCenterToolbarItem` implements `ToolbarItemInterface` and `RequestAwareToolbarItemInterface`, is
  autoconfigured with the tag `backend.toolbar.item`, and is placed next to the System Information item through
  `getIndex()`. It renders the button with the badge; the dropdown is the web component.
- `NotificationController` is a `final readonly` controller like `BookmarkController`, with AJAX routes for list
  (cursor-based paging by `occurred` and `uuid`), count, mark (read, unread, all read) and delete (one, all read).
  Every query is restricted to `userid` of the current backend user (lifecycle spec).
- The web component is written in TypeScript with Lit, compiled 1:1 by `tsc` without a bundler, and registered
  through `Configuration/JavaScriptModules.php`. Labels are imported as `~labels/notifications.messages`, as
  `bookmark-store.js` does with `~labels/core.bookmarks`.
- An action is linked through the backend route `notifications_open`. It marks the notification read, builds the
  target URI with `UriBuilder::buildUriFromRoute()`, and redirects. A middle click therefore also marks read, and
  the URI always carries a valid token for the reading user.

### D8 Action access by route existence and security voters

An action is offered only when `Router::hasRoute()` knows the route and, for a route belonging to a module (its
route option `module`), the reading user is granted the module: `ModuleProvider::accessGranted($identifier, $user)`,
which asks the security voters of `Feature-111236` for any given user, not only the authenticated principal. A route
without a module (e.g. `record_edit`) is offered; the target checks its own permissions, as it does for any link.

### D9 Badge updates: update signal and periodic refresh

Sending to, marking or deleting a notification of the current backend user calls
`BackendUtility::setUpdateSignal('updateNotificationCenter')`, which is a no-op on the command line. The extension
maps the signal through the `updateSignalHook` of `BackendUtility` to the JavaScript event
`typo3:notification-center:update`; the core would add a `case` next to `updateSystemInformationMenu`. The web
component re-reads the count on that event and on a timer, configurable, 300 seconds by default as the System
Information item uses.

### D10 Expiry and cleanup

`expires` is set on insert and on every merged occurrence to `occurred + lifetime`. The lifetime is the
notification's own one or the configured default of 30 days. Every read query filters `expires > now`.

Removal uses the scheduler's table garbage collection task with the option `expireField`, configured in
`Configuration/TCA/Overrides/` under `tx_scheduler_task` `types` `TableGarbageCollectionTask` `taskOptions`, and
guarded by `isset($GLOBALS['TCA']['tx_scheduler_task'])`, as `Deprecation-107550` documents. The scheduler is a
`suggest`, not a `require`.

Notifications of a deleted backend user are removed by a DataHandler `processCmdmap_postProcess` hook on
`be_users` deletions. The core would remove them where it removes a user's other data.

### D11 Configuration

Extension configuration (`ext_conf_template.txt`, read through `ExtensionConfiguration`) holds the default
lifetime in days and the refresh interval in seconds. A `final readonly` configuration object is built from it by
a factory, so services receive typed values. In the core these become keys of
`$GLOBALS['TYPO3_CONF_VARS']['BE']['notifications']`.

## Risks / Trade-offs

- [The `updateSignalHook` is a legacy `SC_OPTIONS` hook] → It is the only extension point for update signals in
  v15 and is not deprecated. In the core the hook is replaced by a `case`, so it does not leak into the core
  design.
- [Users deleted outside DataHandler keep their notifications] → They are never shown (the user cannot log in)
  and are removed when they expire.
- [A toast enqueued for a response that renders nothing, e.g. a download] → The message is stored in the session
  and shown with the next rendered response.
- [Large groups create many rows per sending] → Rows are inserted per recipient in one transaction; very large
  recipient sets are a reason for a message handler, not for a shared row with per-user read state.
- [A stale `delivered = 0` from a raised severity racing with delivery] → The worst case is one extra toast,
  never a lost notification.

## Migration Plan

Nothing to migrate for the extension; it creates its table through the database analyzer. For a core
implementation, an upgrade wizard copies `tx_notifications_notification` into `sys_notification` unchanged,
since the columns are identical, and the extension is removed.

## Open Questions

- The number of notifications per dropdown page (20 as a starting point) and the toolbar position relative to
  the System Information item can be tuned in the prototype without changing specs or tasks.
