# Spec Delta

## Purpose

Keeps a sender that repeats itself, such as a task failing every few minutes, from flooding a user with entries,
by merging repeated notifications with the same key into the unread one.

## ADDED Requirements

### Requirement: Same key updates the unread notification
The system SHALL update the existing notification instead of storing a new one, when a notification with a key is
sent to a recipient who has an unread notification with the same key. Keys are compared per recipient.

#### Scenario: Repeated failure
- **WHEN** a task sends a notification with the key `my_extension.api_unreachable` to user 3 twelve times, and user
  3 reads none of them
- **THEN** user 3 has one notification with that key

#### Scenario: Key of another recipient
- **WHEN** user 3 has an unread notification with a key and the same key is sent to user 5
- **THEN** user 5 gets a notification of their own

### Requirement: The update carries the latest content
The system SHALL replace title, message, arguments, severity, action and origin of the existing notification by
those of the latest occurrence, count the occurrences, and record the time of the last one. The time of the first
occurrence MUST be kept.

#### Scenario: Occurrence count and times
- **WHEN** the third occurrence of a key arrives at 09:35, the first one was at 09:25
- **THEN** the notification shows 3 occurrences, the last at 09:35, created at 09:25, with the content of the third

### Requirement: Repetition stays silent
The system SHALL NOT announce an updated notification with a new toast, unless its new severity is higher than the
stored one.

#### Scenario: Same severity
- **WHEN** an occurrence with the same severity updates an unread notification
- **THEN** no new toast is shown

#### Scenario: Raised severity
- **WHEN** an occurrence with the severity error updates an unread notification with the severity warning
- **THEN** the notification is announced with a toast again

#### Scenario: Lowered severity
- **WHEN** an occurrence with the severity info updates an unread notification with the severity warning
- **THEN** no new toast is shown, and the notification shows the severity info

### Requirement: Read notifications are not reused
The system SHALL store a new notification for a key when the recipient's notification with that key is read or
deleted.

#### Scenario: Occurrence after reading
- **WHEN** user 3 has read the notification with a key and the key is sent again
- **THEN** a new notification is stored and announced with a toast

### Requirement: No key means no merging
The system SHALL store every notification sent without a key as a notification of its own.

#### Scenario: Two notifications without key
- **WHEN** two notifications with identical content and no key are sent to user 3
- **THEN** user 3 has two notifications

### Requirement: Merging is safe under concurrency
The system SHALL leave a recipient with at most one unread notification per key, also when occurrences are sent at
the same time from different processes.

#### Scenario: Two workers send the same key
- **WHEN** two message handlers send a notification with the same key to user 3 at the same time
- **THEN** user 3 has one unread notification with that key, counting both occurrences
