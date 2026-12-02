# Tasks

## 1. Data

- [ ] 1.1 Add the optional `unreadOnly` filter to `NotificationCenter::list()` and
  `NotificationRepository::findPage()` (design W3), and verify with functional tests that it lists only unread
  notifications and that the cursor still works with the filter

## 2. Widget

- [ ] 2.1 Add `typo3/cms-dashboard` to `suggest` and to the dev dependencies through the runner, and verify
  `composer validate` passes
- [ ] 2.2 Implement `NotificationsWidget` with its settings, template and `notifications.widget` labels, and
  register it in `Configuration/Services.php` guarded by `WidgetRegistry` (design W2, W5), and verify with
  functional tests the settings, the rendered list, unread markers, unavailable actions and that only the
  viewing user's notifications are shown
- [ ] 2.3 Verify with a functional test that the container builds and the notification features work without
  EXT:dashboard, and that the widget is registered with it

## 3. Acceptance and documentation

- [ ] 3.1 Add EXT:dashboard to the acceptance instance, and verify with Playwright that a user adds the widget,
  sees their notifications, opens an action and finds the notification read in the notification center
- [ ] 3.2 Document the widget in `README.md` (users) and `INTEGRATOR.md` (presetting settings)
