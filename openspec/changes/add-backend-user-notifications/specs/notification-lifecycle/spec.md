# Spec Delta

## Purpose

Keeps stored notifications private to their recipient and limits how long they are kept, as they can contain
personal data.

## ADDED Requirements

### Requirement: Notifications are private to their recipient
The system SHALL let a user read, mark and delete only their own notifications. Administrators MUST NOT see other
users' notifications in the notification center either.

#### Scenario: Foreign notification identifier
- **WHEN** user 3 requests to mark or delete a notification of user 5 by its identifier
- **THEN** the request is refused and the notification is unchanged

#### Scenario: Administrator
- **WHEN** an administrator opens the notification center
- **THEN** only the administrator's own notifications are listed

### Requirement: Identifiers are not guessable
The system SHALL identify notifications towards the browser by identifiers that cannot be derived from each other.

#### Scenario: Two notifications
- **WHEN** two notifications are stored one after the other
- **THEN** the identifier of one does not allow to compute the other's

### Requirement: Notifications expire
The system SHALL give every notification an expiry, by default 30 days after its last occurrence, read or not. The
period MUST be configurable, and a sender MUST be able to set a shorter lifetime for a notification.

#### Scenario: Default expiry
- **WHEN** a notification last occurs on March 1st with the default period
- **THEN** it expires on March 31st

#### Scenario: Shorter lifetime set by the sender
- **WHEN** a sender sends a notification with a lifetime of one day
- **THEN** it expires one day after its last occurrence

#### Scenario: Occurrence extends expiry
- **WHEN** a deduplicated notification occurs again
- **THEN** its expiry is counted from the new occurrence

### Requirement: Expired notifications are not shown
The system SHALL neither list, count nor announce expired notifications, also before they are removed from storage.

#### Scenario: Expired but not yet removed
- **WHEN** a notification has expired and the garbage collection has not run yet
- **THEN** it is neither listed nor counted

### Requirement: Expired notifications are removed
The system SHALL remove expired notifications with the table garbage collection task of the scheduler, when the
scheduler is installed. Without the scheduler the system MUST keep working.

#### Scenario: Garbage collection run
- **WHEN** the table garbage collection task runs for the notification table
- **THEN** all expired notifications are removed

#### Scenario: Scheduler not installed
- **WHEN** the scheduler extension is not installed
- **THEN** sending, delivery and the notification center work, and expired notifications stay hidden

### Requirement: Notifications of deleted users are removed
The system SHALL remove all notifications of a backend user when the user is deleted.

#### Scenario: User deleted
- **WHEN** an administrator deletes backend user 5
- **THEN** no notification of user 5 is left in storage
