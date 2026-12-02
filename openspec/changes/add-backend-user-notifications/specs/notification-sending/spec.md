# Spec Delta

## Purpose

Lets the core and extensions address a persistent notification to backend users from any context, whether a
backend request, the command line, a scheduler task or a message handler.

## ADDED Requirements

### Requirement: Sending works in every context
The system SHALL accept a notification from a backend request, a console command, a scheduler task and a message
handler alike. Sending MUST NOT require a backend user or a session in the sending context.

#### Scenario: Sending from the command line
- **WHEN** a console command sends a notification to the backend user with uid 3
- **THEN** a notification for user 3 is stored
- **AND** no backend user session is created or required

#### Scenario: Sending from a backend request to another user
- **WHEN** backend user 1 performs an action that sends a notification to backend user 3
- **THEN** a notification for user 3 is stored
- **AND** user 1 does not receive it

### Requirement: Recipients are addressed by uid
The system SHALL address a single backend user by uid. Usernames and e-mail addresses MUST NOT be accepted as
recipients.

#### Scenario: Recipient given as uid
- **WHEN** a notification is sent to the backend user with uid 3
- **THEN** it is stored for user 3

#### Scenario: Recipient given as username
- **WHEN** a sender tries to address a recipient by username
- **THEN** the API offers no way to do so, and no notification is stored

### Requirement: Group recipients are resolved per member
The system SHALL resolve a backend user group recipient into one notification per member at sending time. Members
are the users of the group and of every group that includes it as a subgroup. Later members MUST NOT receive
earlier notifications.

#### Scenario: Notification to a group
- **WHEN** a notification is sent to a group with members 3 and 5
- **THEN** one notification is stored for user 3 and one for user 5, each with its own read state

#### Scenario: Member through a group that includes the group
- **WHEN** a notification is sent to group 2, and user 8 is a member of group 4, which has group 2 as a subgroup
- **THEN** user 8 receives the notification

#### Scenario: Member joins after sending
- **WHEN** user 7 is added to the group after the notification was sent
- **THEN** user 7 has no notification from that sending

### Requirement: All administrators can be addressed
The system SHALL offer all administrators as a recipient, resolved into one notification per administrator at
sending time.

#### Scenario: Notification to all administrators
- **WHEN** a notification is sent to all administrators, and users 1 and 2 are administrators
- **THEN** one notification is stored for user 1 and one for user 2

### Requirement: Inactive users receive nothing
The system SHALL skip recipients that are disabled, deleted, or outside their start and end time at sending time.
A recipient appearing more than once in one sending MUST receive one notification.

#### Scenario: Disabled recipient
- **WHEN** a notification is sent to a group whose member 5 is disabled
- **THEN** no notification is stored for user 5

#### Scenario: User addressed directly and through a group
- **WHEN** one sending names user 3 directly and a group containing user 3
- **THEN** exactly one notification is stored for user 3

### Requirement: Invalid notifications are rejected
The system SHALL reject a notification without a recipient or without a title, and a deduplication key or origin
longer than the allowed length, with an exception naming the problem. Nothing MUST be stored for a rejected
notification.

#### Scenario: Missing title
- **WHEN** a notification without a title is sent
- **THEN** the sending fails with an exception
- **AND** no notification is stored

### Requirement: Sending can be modified or stopped by extensions
The system SHALL dispatch a PSR-14 event for each sending before anything is stored. A listener MUST be able to
change the content and the recipients, or stop the sending.

#### Scenario: Listener stops a sending
- **WHEN** a listener stops a sending
- **THEN** no notification of that sending is stored

#### Scenario: Listener adds a recipient
- **WHEN** a listener adds user 9 to the recipients
- **THEN** user 9 receives the notification as well

### Requirement: Sending returns the stored notifications
The system SHALL return to the sender the identifiers of the notifications stored by a sending, one per
recipient. A sending that stores nothing MUST return an empty result, not fail.

#### Scenario: All recipients skipped
- **WHEN** every recipient of a sending is disabled
- **THEN** the sending returns an empty result without an error
