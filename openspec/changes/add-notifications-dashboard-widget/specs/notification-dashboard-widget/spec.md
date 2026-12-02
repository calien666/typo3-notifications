# Spec Delta

## Purpose

Shows the current backend user's latest notifications in a dashboard widget, so that users who start on the
dashboard see them without opening the notification center.

## ADDED Requirements

### Requirement: Widget lists the user's latest notifications
The system SHALL offer a dashboard widget that lists the notifications of the current backend user, newest
occurrence first, each with severity, translated title and message, the time of the last occurrence, the number
of occurrences when greater than one, and the action when available. Unread notifications MUST be marked so that
they are distinguishable from read ones without relying on color alone.

#### Scenario: Notifications present
- **WHEN** user 3 has twelve notifications and a widget showing ten of them
- **THEN** the widget lists the ten with the most recent occurrence, newest first

#### Scenario: Empty list
- **WHEN** user 3 has no notifications
- **THEN** the widget states that there are no notifications

### Requirement: Widget shows only the current user's notifications
The system SHALL show in the widget only the notifications of the backend user viewing the dashboard, for
administrators as well, and independent of who placed the widget or how the dashboard was shared.

#### Scenario: Administrator
- **WHEN** an administrator views a dashboard with the widget
- **THEN** the widget lists the administrator's own notifications only

### Requirement: Widget settings
The system SHALL let the user set per widget instance how many notifications are shown, ten by default, and
whether only unread notifications are shown, off by default. An integrator MAY preset either setting in the
widget registration, which locks it for users.

#### Scenario: Unread only
- **WHEN** a widget instance is set to show unread notifications only, and user 3 has two unread and five read
  notifications
- **THEN** the widget lists the two unread notifications

#### Scenario: Two instances
- **WHEN** user 3 places two instances of the widget with different settings
- **THEN** each instance lists notifications according to its own settings

### Requirement: Action from the widget
The system SHALL open the action of a notification from the widget through the same route as the notification
center, which marks the notification read. An action that is not available to the user MUST NOT be shown.

#### Scenario: Open action
- **WHEN** user 3 opens the action of an unread notification in the widget
- **THEN** the action's target opens in the content area and the notification is read

#### Scenario: Module not accessible
- **WHEN** the action of a notification points to a module user 3 has no access to
- **THEN** the widget shows the notification without the action

### Requirement: Widget refresh and link to the notification center
The system SHALL let the user refresh the widget, and offer a link that opens the notification center, where
notifications are marked and deleted.

#### Scenario: Refresh
- **WHEN** a notification is sent to user 3 while the dashboard is open, and user 3 refreshes the widget
- **THEN** the widget lists the new notification

### Requirement: Widget without the dashboard
The system SHALL work without EXT:dashboard installed, and only register the widget when it is.

#### Scenario: Dashboard not installed
- **WHEN** EXT:dashboard is not installed
- **THEN** the notification center and all other notification features work, and no widget is registered
