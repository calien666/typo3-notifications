# Candidates in the TYPO3 core

> **Status:** input for the discussion, no decision. Which messages of the core become notifications is for the
> core to decide, once the feature is accepted and its implementation starts (see the
> [concept](README.md), section 13).

Places in the TYPO3 v15 core where a notification could be added. As everywhere in the concept, a notification is
an addition: e-mails, `sys_log` entries and status displays stay as they are.

Basis: `typo3/cms-*` `dev-main` at `b0822feeab` (2026-12-02), as installed by this repository's dev
dependencies. Paths are relative to `.Build/vendor/typo3/`. Line numbers are those of that state and will drift.

## 1. Actions that concern another backend user

The strongest group: one user does something that another user should know about, and the other user is not told
inside the backend today.

| Place | What happens | Told today | Recipient |
| :--- | :--- | :--- | :--- |
| `cms-workspaces/Classes/Hook/DataHandlerHook.php:213`, handled by `MessageHandler/StageChangeNotificationHandler.php:34` and `Notification/StageChangeNotification::notifyStageChange()` | Changes are sent to another workspace stage. The `StageChangeMessage` carries the recipients, keyed by backend user uid, and the acting user. | E-mail only, plus a `sys_log` entry. | The stage recipients. Additional e-mail addresses entered by hand have no backend user. |
| `cms-workspaces/Classes/Notification/StageChangeNotification.php:112`, `:120` | The stage change e-mail cannot be sent (mailer error, invalid address). | `logger->warning()` only, in the worker. | The acting user (`currentUserRecord`), whose recipients never got the e-mail. |
| `cms-beuser/Classes/Controller/BackendUserController::initiatePasswordResetAction()` (`:336`) | An administrator starts a password reset for another user. | Flash message to the administrator; reset e-mail to the user. | The affected user. The reset e-mail itself must stay an e-mail. |
| `cms-backend/Classes/Controller/MfaAjaxController::deactivateAction()` (`:83`) | An administrator deactivates MFA providers of another user. | Response to the administrator only. | The affected user. |
| `cms-backend/Classes/Controller/SwitchUserController::switchUserAction()` (`:62`, `SwitchUserEvent` at `:102`) | An administrator switches to another user's account. | `sys_log` only (`:88`). | The affected user, shown in their own session, not in the switched one. |
| `cms-beuser/Classes/Controller/BackendUserController::terminateBackendUserSessionAction()` (`:416`) | An administrator ends another user's session. | Flash message to the administrator. | The affected user, after logging in again. The method has the session id; the user uid has to be read from the session. |

## 2. Work without a user: scheduler, CLI, message bus

There is no backend user in these contexts, so recipients are a group or all administrators, unless the work
knows who started it.

| Place | What happens | Told today | Recipient |
| :--- | :--- | :--- | :--- |
| `cms-scheduler/Classes/Scheduler::executeTask()` (`:176`), `AfterTaskExecutionEvent` dispatched in `finally` (`:207`) | A scheduler task fails. The event carries the task, the success flag and the exception, so one listener covers every task, including commands run as tasks. | `logger->error()`, `lastexecution_failure` on the task, shown in the scheduler module. | Administrators, or a group configured per task. |
| `cms-scheduler/Classes/Command/SchedulerExecuteCommand.php:120` | A task run by cron throws. | The message is written to the console only, which cron usually discards. | Covered by the row above. |
| `cms-linkvalidator/Classes/Task/ValidatorTask::reportEmail()` (`:248`) | The task finds broken links. | E-mail to addresses configured in the task or page TSconfig. | Editors of the checked page tree, or a group. The configured recipients are addresses, not users. |
| `cms-reports/Classes/Task/SystemStatusUpdateTask::execute()` (`:62`), `sendNotificationEmail()` (`:80`) | The system status task finds a problem. | E-mail to addresses configured in the task. | Administrators. |
| `cms-webhooks/Classes/MessageHandler/WebhookMessageHandler::__invoke()` (`:56`) | Sending a webhook fails. The handler catches the exception, so the message bus never sees a failure, and no retry happens. | `logger->error()` without the webhook identifier. | Administrators. |
| `cms-reactions/Classes/Http/Middleware/ReactionResolver` | A reaction fails. | `logger->warning()` and the call record of the reaction. | Administrators. |
| `cms-core/Classes/Command/FailedMessagesRetryCommand`, `ConsumeMessagesCommand` | Messages fail again or end in the failure transport (empty by default, `cms-core/Configuration/DefaultConfiguration.php:1715`). | Console output only. | Administrators. |
| `cms-core/Classes/Command/UpgradeWizardRunCommand`, `UpdateLanguagePackCommand` | Upgrade wizards or language packs run on the CLI, e.g. during a deployment. | Console output only. | Administrators. Lower value. |

## 3. Security events

| Place | What happens | Told today | Recipient |
| :--- | :--- | :--- | :--- |
| `cms-backend/Classes/EventListener/FailedLoginAttemptNotification::__invoke()` (`:77`) | Failed backend logins exceed the threshold, or an MFA verification fails. | E-mail to `BE.warning_email_addr`; `sys_log`. | Administrators; for a failed MFA verification also the account owner, at their next login. |
| `cms-backend/Classes/Security/EmailLoginNotification::emailAtLogin()` (`:67`) | A backend user logs in. | E-mail to the user if they enabled it, and to `BE.warning_email_addr` depending on `BE.warning_mode`. | The user, for the opt-in part. Lower value, as the user is the one logging in. |
| `cms-install/Classes/Authentication/AuthenticationService::sendLoginSuccessfulMail()` (`:82`), `sendLoginFailedMail()` (`:105`) | Someone logs in to the Install Tool, or fails to. | E-mail to `BE.warning_email_addr`. | Administrators. The Install Tool has no backend user session; the notification is stored for each administrator. |

## 4. States shown only passively today

These are states, not events. A notification would need to be sent when the state changes, which the core does
not detect today in most cases.

| Place | State | Shown today | Recipient |
| :--- | :--- | :--- | :--- |
| `cms-belog/Classes/EventListener/SystemInformationEventListener::appendMessage()` (`:47`) | New PHP errors in `sys_log` since the user's last look (`fetchLastAccessTimestamp()`, `:92`). | Badge and count in the System Information item. | Administrators. |
| `cms-scheduler/Classes/SystemInformation/ToolbarItemProvider::getItem()` (`:52`) | The scheduler never ran, or its last run is incomplete. | Warning in the System Information item. | Administrators. |
| `cms-reports/Classes/Service/StatusService::storeHighestSeverity()` (`:111`) | The highest severity of all status reports rises, e.g. from OK to error. No comparison with the previous value exists today. | A message in the About module, and the Reports module itself. | Administrators. |
| `cms-install/Classes/Report/InstallStatusReport::getRemainingUpdatesStatus()`, `getNewVersionStatus()` | Upgrade wizards are pending; a core update or security release is available. | Reports module. | Administrators. |
| `cms-extensionmanager/Classes/Report/ExtensionStatus::getSecurityStatusOfExtensions()` | An installed extension is marked insecure or outdated. | Reports module. | Administrators. |
| `cms-redirects/Classes/Report/Status/RedirectStatus::getConflictingRedirectsStatus()` | Redirects conflict with each other. | Reports module. | Administrators, or editors maintaining redirects. |

## 5. Results of long operations within a request

The acting user gets a flash message or a toast today, which is gone after the next click. Flash messages stay as
they are; the candidate is an additional notification for results worth reading again.

| Place | What happens | Told today | Recipient |
| :--- | :--- | :--- | :--- |
| `cms-workspaces/Classes/Controller/WorkspacesAjaxController::publishEntireWorkspace()` (`:810`) | A whole workspace is published in batches, with counts of processed records and errors. | Progress and result in the browser. | The acting user; a partly failed publish of many records is worth keeping. |
| `cms-recycler/Classes/Controller/RecyclerAjaxController::undoRecordsAction()` (`:88`), `deleteRecordsAction()` (`:111`) | Records are restored or deleted for good, in bulk. | A toast with the count. | The acting user, as a record of what was purged. |
| `cms-impexp/Classes/Controller/ImportController.php:227` | An import produces warnings (`getWarningLog()`), each shown as a flash message. | Flash messages. | The acting user. |
| `cms-extensionmanager` install, update and removal of extensions | An administrator changes the installed extensions. | Flash message to the acting administrator; `sys_log`. | The other administrators. |

## 6. Not candidates

- The password reset e-mail itself, as the user is not logged in.
- The test e-mail of the Install Tool, and the Install Tool's maintenance operations: they run without a backend
  user session, and their result is shown right away.
- E-mails to frontend users (`cms-felogin`) and form finishers (`cms-form`).
- Locked records (`sys_lockedrecords`): a state checked when a record is opened, not an event.
- Internal notes (`cms-sys-note`): they have no addressee.
- Quick feedback such as "record saved", and flash messages in general.

## 7. Observations for the concept

- **Recipients are often addresses, not users.** The link validator, the system status task and
  `BE.warning_email_addr` name e-mail addresses. A notification needs backend users or groups. Matching addresses
  to backend users, or naming users instead of addresses, is a follow-up idea (concept, section 15), not part of
  the prototype.
- **A few central hook points cover a lot.** `AfterTaskExecutionEvent` covers every scheduler task, and the
  `StageChangeMessage` handler covers every stage change. These need no change in the individual tasks.
- **No adapter on the flash message queue.** Several results bypass it (recycler, workspace publish, MFA
  deactivation return JSON), and flash messages stay unchanged. A notification is always an explicit call of the
  sender.
