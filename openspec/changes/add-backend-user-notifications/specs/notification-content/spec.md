# Spec Delta

## Purpose

Defines what a notification carries and how its content is presented to the reading user: severity, translatable
title and message with arguments, an optional action link and an optional origin.

## ADDED Requirements

### Requirement: Severity uses the feedback severities
The system SHALL give every notification one of the severities of flash messages: notice, info, ok, warning or
error. A notification sent without a severity MUST get info.

#### Scenario: Default severity
- **WHEN** a notification is sent without a severity
- **THEN** it is stored and shown with the severity info

### Requirement: Title and message are translated for the reader
The system SHALL store title and message as given and translate label references when they are displayed, into
the backend language of the reading user, not the language of the sender.

#### Scenario: Sender without a language
- **WHEN** a console command sends a notification whose title is a label reference, to a user whose backend
  language is German
- **THEN** the user sees the German translation of the label

#### Scenario: Two readers with different languages
- **WHEN** the same notification is sent to a German and an English user
- **THEN** each sees the title in their own backend language

### Requirement: Label references in both notations
The system SHALL accept label references in the file notation (`LLL:EXT:…`) and in the translation domain notation
(`domain.resource:identifier`).

#### Scenario: Translation domain notation
- **WHEN** the title is `backend.messages:labels.example` and that label exists
- **THEN** the translated label is shown

### Requirement: Arguments fill placeholders
The system SHALL store arguments with the notification and use them to fill the placeholders of the translated
title and message, sprintf placeholders including positional ones, or ICU placeholders.

#### Scenario: Sprintf arguments
- **WHEN** the message label reads `%d records created, %d failed` and the arguments are 120 and 3
- **THEN** the message shows `120 records created, 3 failed`

#### Scenario: ICU arguments
- **WHEN** the message label is an ICU message with a named placeholder `count` and the arguments contain count 5
- **THEN** the placeholder is replaced by 5

### Requirement: Plain text is shown as it is
The system SHALL show a title or message that is no resolvable label reference unchanged, including text that
contains colons.

#### Scenario: Text with a colon
- **WHEN** the title is `Import finished: 120 records`
- **THEN** exactly this text is shown

#### Scenario: Label reference that does not resolve
- **WHEN** the title is a label reference whose label does not exist
- **THEN** the reference is shown as it is

### Requirement: Content is shown as text
The system SHALL output title, message and arguments as text. Markup in them MUST NOT be interpreted.

#### Scenario: Markup in a message
- **WHEN** the message contains `<script>`
- **THEN** it is shown literally and not executed

### Requirement: Action links to a backend route
The system SHALL allow at most one action per notification, consisting of a backend route identifier, route
parameters and an optional label. The link MUST be built when the notification is displayed, for the reading user.

#### Scenario: Action to a record
- **WHEN** a notification has an action to the record edit route with parameters for record 42 of a table
- **THEN** the notification center shows a link that opens the record 42 for editing

### Requirement: Unavailable actions are hidden
The system SHALL show a notification without its action when the route no longer exists or the reading user has no
access to the module the route belongs to.

#### Scenario: Route removed with its extension
- **WHEN** the extension providing the action's route has been uninstalled
- **THEN** the notification is shown without the action

#### Scenario: No access to the module
- **WHEN** the reading user has no access to the module of the action's route
- **THEN** the notification is shown without the action

### Requirement: Origin identifies the sender
The system SHALL store an optional origin identifier, such as `scheduler` or `my_extension.import`, and offer it to
filtering and grouping. The origin MUST NOT be shown as content.

#### Scenario: Notification with origin
- **WHEN** a notification is sent with the origin `my_extension.import`
- **THEN** the origin is stored with it and available in the notification data
