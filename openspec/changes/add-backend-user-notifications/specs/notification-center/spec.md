# Spec Delta

## Purpose

Gives every backend user a place in the toolbar where they see their notifications, read them again after the
toast is gone, and mark or delete them.

## ADDED Requirements

### Requirement: Toolbar item with unread count
The system SHALL show a notification center item in the backend toolbar of every backend user, with the number of
the user's unread notifications. The number MUST NOT be shown when it is zero.

#### Scenario: Unread notifications
- **WHEN** user 3 has four unread and two read notifications
- **THEN** the toolbar item shows the count 4

#### Scenario: Nothing unread
- **WHEN** user 3 has no unread notifications
- **THEN** the toolbar item shows no count

### Requirement: Accessible toolbar item
The system SHALL give the toolbar item and its count a text alternative that names the number of unread
notifications, and make the list usable with the keyboard.

#### Scenario: Screen reader
- **WHEN** a screen reader focuses the toolbar item with four unread notifications
- **THEN** it announces the notification center and the four unread notifications

### Requirement: List of the user's notifications
The system SHALL list the user's notifications in the toolbar item's dropdown, newest occurrence first, each with
severity, translated title and message, the time of the last occurrence, the number of occurrences when greater
than one, and the action when available.

#### Scenario: Deduplicated notification
- **WHEN** the list contains a notification that occurred 12 times, last at 09:35
- **THEN** its entry shows the count 12 and the time 09:35

#### Scenario: Empty list
- **WHEN** the user has no notifications
- **THEN** the dropdown states that there are no notifications

### Requirement: Unread notifications stand out
The system SHALL mark unread notifications in the list so that they are distinguishable from read ones without
relying on color alone.

#### Scenario: Mixed list
- **WHEN** the list shows read and unread notifications
- **THEN** unread entries carry a visible and announced unread marker

### Requirement: Marking read and unread
The system SHALL let the user mark a single notification read or unread, and all notifications read at once.

#### Scenario: Mark all read
- **WHEN** the user marks all notifications read
- **THEN** every notification of the user is read and the count disappears

#### Scenario: Mark unread again
- **WHEN** the user marks a read notification unread
- **THEN** it counts as unread again, without a new toast

### Requirement: Following the action marks read
The system SHALL mark a notification read when the user follows its action.

#### Scenario: Action followed
- **WHEN** the user follows the action of an unread notification
- **THEN** the linked route opens and the notification is read

### Requirement: Deleting notifications
The system SHALL let the user delete a single notification, and all read notifications at once. A deleted
notification MUST be removed from storage.

#### Scenario: Delete one
- **WHEN** the user deletes a notification
- **THEN** it disappears from the list and is removed from storage

#### Scenario: Delete all read
- **WHEN** the user deletes all read notifications
- **THEN** only unread notifications remain

### Requirement: Long lists stay usable
The system SHALL show a limited number of notifications in the dropdown and load older ones on request.

#### Scenario: Many notifications
- **WHEN** the user has more notifications than the dropdown shows at once
- **THEN** the dropdown offers to load older notifications

### Requirement: Separate from System Information
The system SHALL keep the notification center separate from the System Information toolbar item. Neither item MUST
change the other's counts or entries.

#### Scenario: Errors in the log
- **WHEN** new PHP errors are counted by the System Information item
- **THEN** the notification center's count is unaffected
