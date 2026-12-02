# Proposal

## Why

The notification center in the toolbar is a dropdown: it is made for checking what is new, not for keeping an
eye on notifications while working. Many backend users start on the dashboard, which already shows personal
information such as bookmarks and the latest changed pages. A widget listing the user's latest notifications
puts them where these users look first, using the dashboard's own means: per-instance settings, refresh, and
placement chosen by the user.

This is a follow-up to `add-backend-user-notifications` (concept section 15) and depends on it. It is drafted
now so the Feature Unit sees the complete picture, and implemented only once the notification center itself is
accepted.

## What Changes

- A dashboard widget "Latest notifications" lists the notifications of the current backend user, newest
  occurrence first, with severity, translated title and message, time, occurrences and action.
- Each widget instance has settings for the number of notifications shown and for showing unread ones only.
- Opening the action of a notification from the widget marks it read, as in the notification center.
- The widget can be refreshed, and links to the notification center for marking and deleting.
- The widget is only available when EXT:dashboard is installed; the extension does not require it.

Out of scope: marking and deleting from the widget, pagination through all notifications, a widget for other
users' notifications, and a number widget with the unread count.

## Capabilities

### New Capabilities

- `notification-dashboard-widget`: the dashboard widget listing the current user's latest notifications.

### Modified Capabilities

None. The widget reads notifications through the existing notification center and opens actions through its
existing route; `notification-center` and `notification-content` are unchanged.

## Impact

- New extension code: a widget class, its registration in `Configuration/Services.php` guarded by the presence
  of EXT:dashboard, a Fluid template and labels.
- `composer.json` suggests `typo3/cms-dashboard`.
- In a core implementation the widget lives in EXT:dashboard, next to the Bookmarks widget, and reads from the
  notification center in EXT:backend; no optional dependency is needed there.
