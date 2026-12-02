# Spec Delta

## Purpose

Announces new notifications to their recipient with a toast in the backend, exactly once, and keeps the unread
count of the notification center current without a page reload where the backend can do so.

## ADDED Requirements

### Requirement: New notifications are announced with a toast
The system SHALL announce each new notification of a user with a toast on the user's next backend request that is
not an AJAX request. The toast MUST show the translated title and message and the severity.

#### Scenario: Notification from a worker
- **WHEN** a message handler sends a notification to user 3, and user 3 then opens a backend module
- **THEN** a toast with the notification's title, message and severity is shown

#### Scenario: AJAX request
- **WHEN** the next request of user 3 is an AJAX request
- **THEN** the notification is not announced with it, and stays new

### Requirement: Many new notifications are summarized
The system SHALL announce at most five new notifications of a request with a toast each, the most recent ones, and
announce the remaining ones with a single toast naming their number and pointing to the notification center. All
of them MUST count as announced.

#### Scenario: Eight new notifications
- **WHEN** user 3 has eight new notifications and opens a backend module
- **THEN** five toasts show the five most recent notifications
- **AND** one toast states that three more notifications are in the notification center

### Requirement: A notification is announced once
The system SHALL mark a notification as delivered in the request that announces it, so that it is announced once,
also with several sessions or parallel requests of the same user.

#### Scenario: Two sessions
- **WHEN** user 3 is logged in from two browsers and both load a backend page at the same time
- **THEN** the toast of a new notification is shown in only one of them

#### Scenario: Next page load
- **WHEN** a notification has been announced and the user loads another page
- **THEN** it is not announced again

### Requirement: Delivery does not mark as read
The system SHALL keep an announced notification unread until the user reads, marks or deletes it in the
notification center.

#### Scenario: Toast closed
- **WHEN** the user closes the toast of a notification
- **THEN** the notification is still unread in the notification center

### Requirement: Count follows the user's own changes
The system SHALL update the unread count at once when the user reads, marks or deletes notifications in the
notification center, and with the next backend response when a request of the user sends, reads or deletes one of
the user's own notifications.

#### Scenario: Marked in the list
- **WHEN** the user marks a notification read in the notification center
- **THEN** the unread count decreases without a page reload

#### Scenario: Notification to oneself within a request
- **WHEN** a backend module sends a notification to the user performing the action
- **THEN** the unread count of that user includes it after the module's response

### Requirement: Count is refreshed periodically
The system SHALL refresh the unread count of an open backend at a configurable interval, five minutes by default,
so that notifications sent from another context reach the count without a page load.

#### Scenario: Notification from the command line
- **WHEN** a console command sends a notification to a user whose backend is open
- **THEN** the unread count includes it at the latest after the refresh interval
