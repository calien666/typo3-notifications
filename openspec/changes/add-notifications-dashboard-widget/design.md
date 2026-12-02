# Design

## Context

`add-backend-user-notifications` adds stored notifications and the notification center in the toolbar. The
dashboard of TYPO3 v15 offers configurable widgets (Feature-107036), and lists of the current user's data
already exist as widgets: Bookmarks (Feature-107873) and Latest changed pages. This change adds a widget on top
of the existing notification center, without changing it.

## Goals / Non-Goals

Goals:

- A widget that a core implementation takes over unchanged, as EXT:dashboard does with bookmarks.
- No new storage, routes or JavaScript: the widget reads through `NotificationCenter` and links to the existing
  open route.

Non-goals:

- Marking and deleting in the widget. The notification center does this; a second place doubles the UI and its
  tests.
- Pagination through all notifications (see Open Questions).

## Decisions

### W1 Names map 1:1 to EXT:dashboard

| Concern | Extension | Core (EXT:dashboard) |
| :--- | :--- | :--- |
| Widget class | `Calien\Notifications\Widgets\NotificationsWidget` | `TYPO3\CMS\Dashboard\Widgets\NotificationsWidget` |
| Service id / identifier | `dashboard.widget.notifications` / `notifications` | the same |
| Registration | `Configuration/Services.php`, guarded | `Configuration/Services.yaml` of EXT:dashboard |
| Labels | `notifications.widget` | `dashboard.widget_notifications` |
| Template | `Resources/Private/Templates/Widget/NotificationsWidget.fluid.html` | the same path in EXT:dashboard |
| Widget group | `general` | the same |

### W2 Widget renderer with settings, like the Bookmarks widget

The widget implements `WidgetRendererInterface`. `getSettingsDefinitions()` returns `limit` (int, default 10)
and `unreadOnly` (bool, default false); a key present in the registration's `$options` presets the setting and
marks it `readonly`, as `BookmarksWidget` does. `renderWidget()` reads the notifications of
`$context->request`'s backend user and returns a `WidgetResult` with `refreshable: true`.

### W3 Data through the notification center

The widget calls `NotificationCenter::list()` with the setting `limit` and maps the page's items into the
template. `unreadOnly` needs a filter the center does not offer yet: `list()` gains an optional
`bool $unreadOnly = false`, passed through to `NotificationRepository::findPage()` as a condition on
`read_time = 0`. This is the only change to existing code, and is backwards compatible.

### W4 Actions through the open route

Each action links to the `notifications_open` route with the notification's uuid, the same URL the notification
center's list returns, so opening marks the notification read and checks access again. Unavailable actions are
already `null` in the list items (design D8 of the main change).

### W5 Registration only with EXT:dashboard

`Configuration/Services.php` registers the widget inside
`if ($containerBuilder->hasDefinition(WidgetRegistry::class))`, as `EXT:sys_note` does. A registration in
`Services.yaml` would break the container on installations without the dashboard. `composer.json` lists
`typo3/cms-dashboard` under `suggest`.

## Risks / Trade-offs

- **The widget does not update itself.** A notification sent while the dashboard is open appears after a
  refresh of the widget or the dashboard, not with the badge's update signal. The badge's event is dispatched in
  the top frame, the dashboard renders in the content frame; listening across frames is possible, but adds
  JavaScript for a minor gain. Accepted for the first version.
- **Read state changes elsewhere are not reflected** until the next refresh, for the same reason.

## Open Questions

- Pagination: the dashboard paginates list widgets by page number (`PaginatedListDataProviderInterface`,
  Feature-101534), the notification center by cursor. Offering pages in the widget needs an offset query next
  to the cursor one. Worth it, or is the link to the notification center enough?
- Should the widget follow the update signal after all, by listening to `typo3:notification-center:update`
  in the top frame and refreshing itself?
