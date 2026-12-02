# Tasks

## 1. Tooling

- [x] 1.1 Add the dev dependencies for PHPStan (with `phpstan/phpstan-phpunit`, as the core does;
  `saschaegerer/phpstan-typo3` does not support v15 yet) and php-cs-fixer through the runner, and verify they
  install with `Build/Scripts/runTests.sh -s composerUpdate`
- [x] 1.2 Add the suites `unit`, `unitRandom`, `functional` (sqlite, mariadb, mysql, postgres), `phpstan`,
  `phpstanGenerateBaseline`, `cgl`, `lintPhp`, `checkBom`, `checkExceptionCodes` and `composerValidate` to
  `runTests.sh`, derived from the core runner, with their configuration files, and verify each suite runs and
  fails on a planted violation
- [ ] 1.3 Add the suites `npmInstall`, `lintJs` and `buildJs` with `Build/package.json` and `Build/tsconfig.json`
  for a `tsc` 1:1 build, and verify `buildJs` emits an empty build without errors
- [x] 1.4 Add a Playwright acceptance suite (`e2e`, `e2e-prepare`) against a TYPO3 v15 composer instance built by
  the runner, and verify the login and a backend smoke test pass
- [ ] 1.5 Add the suites `checkTestMethodsPrefix` and `checkIntegrityXliff` from the core scripts, and verify each
  fails on a planted violation

## 2. Storage and configuration

- [x] 2.1 Declare `tx_notifications_notification` in `ext_tables.sql` with the columns and indexes of design D2,
  and verify with a functional test that the table and its unique index `(userid, dedup_open)` exist
- [x] 2.2 Add `ext_conf_template.txt` with lifetime (days, default 30) and refresh interval (seconds, default
  300), the readonly configuration object and its factory, and verify defaults and custom values with unit tests
- [x] 2.3 Add `composer.json` metadata (`suggest` for `typo3/cms-scheduler`) and document installation and
  configuration in `INTEGRATOR.md`, and verify `composer validate` passes through the runner

## 3. Sending

- [ ] 3.1 Implement the `Notification`, `Recipients` and `BackendRouteAction` value objects with their
  validation exceptions, and verify valid and invalid construction with unit tests (sending spec: "Invalid
  notifications are rejected")
- [ ] 3.2 Implement recipient resolution for users, groups (through `GroupResolver`) and administrators,
  skipping inactive users and de-duplicating uids, and verify every recipient scenario of the sending spec with
  functional tests
- [ ] 3.3 Implement `NotificationService::notify()` with `BeforeNotificationIsSentEvent`, storing one row per
  recipient and returning the uuids, and verify the sending spec scenarios with functional tests, including one
  that sends from a console command without a backend user
- [ ] 3.4 Document the sending API, recipients and the event in `DEVELOPER.md`, and verify its code examples
  against the implemented signatures

## 4. Deduplication

- [ ] 4.1 Implement insert-or-merge on the unique index (design D4), including occurrence count, last occurrence,
  expiry and re-announcement on a raised severity, and verify every scenario of the deduplication spec with
  functional tests on sqlite and postgres
- [ ] 4.2 Verify with a functional test that a second insert of the same unread key for the same user is merged
  through the constraint violation path, on mariadb and mysql as well
- [ ] 4.3 Document keys and their behaviour in `DEVELOPER.md`, and verify the example key format matches the
  validation

## 5. Content rendering

- [ ] 5.1 Implement the rendering of title and message with `LanguageService::label()` for a given backend user,
  and verify the content spec scenarios for both label notations, sprintf and ICU arguments, plain text with a
  colon and unresolvable references with functional tests
- [ ] 5.2 Implement action resolution with `Router::hasRoute()`, module access through the security voters and
  the URI built for the reading user, and verify the "Unavailable actions are hidden" scenarios with functional
  tests
- [ ] 5.3 Add the XLIFF 2.0 label file `Resources/Private/Language/messages.xlf` with the labels used so far, and
  verify it with the `checkIntegrityXliff` suite

## 6. Delivery

- [ ] 6.1 Implement the delivery middleware (design D5) with the conditional update and the session-stored toast,
  and verify the delivery spec scenarios with functional tests, including AJAX requests and two parallel claims
- [ ] 6.2 Set the `updateNotificationCenter` update signal when a request changes notifications of its own user,
  and map it through the `updateSignalHook` to the JavaScript event, and verify the emitted markup with a
  functional test

## 7. Notification center backend

- [ ] 7.1 Implement the AJAX controller and routes for list (cursor paging), count, mark and delete, restricted to
  the current user, and verify every scenario of the center and lifecycle specs about lists, marking, deleting
  and foreign identifiers with functional tests
- [ ] 7.2 Implement the `notifications_open` route that marks read and redirects to the action, and verify the
  "Following the action marks read" scenario and the refusal for a foreign notification with functional tests
- [ ] 7.3 Implement the toolbar item with the unread count, registered through the `backend.toolbar.item` tag,
  and verify with a functional test that it renders for a backend user and shows no count when nothing is unread

## 8. Notification center frontend

- [ ] 8.1 Implement the Lit web component for the dropdown (list, paging, marking, deleting, empty state, unread
  marker, keyboard use and text alternatives), registered in `Configuration/JavaScriptModules.php`, and verify
  `lintJs` and `buildJs` pass
- [ ] 8.2 Refresh the count on the update event and on the configured interval, and verify with an acceptance
  test that a notification sent from the command line appears in the count without a page load
- [ ] 8.3 Verify the center spec scenarios that need a browser (toast, count, list, marking, action, screen reader
  text of the badge) with acceptance tests
- [ ] 8.4 Document the notification center for editors in `README.md`, and verify the described steps against the
  acceptance tests

## 9. Lifecycle

- [ ] 9.1 Filter expired notifications in every read, count and delivery query, and verify the "Expired
  notifications are not shown" scenario with functional tests
- [ ] 9.2 Register the table in the table garbage collection task with `expireField` through a guarded TCA
  override, and verify with a functional test that the task removes expired rows and that the extension works
  without the scheduler installed
- [ ] 9.3 Remove notifications of deleted backend users through the DataHandler hook, and verify the "User
  deleted" scenario with a functional test
- [ ] 9.4 Document expiry, cleanup and the data protection notes in `INTEGRATOR.md`, and verify the documented
  configuration keys exist in `ext_conf_template.txt`

## 10. Integration

- [ ] 10.1 Run `cgl -n`, `lintPhp`, `phpstan`, `unit`, `checkBom`, `checkExceptionCodes`,
  `checkTestMethodsPrefix` and `checkIntegrityXliff`, and verify all pass
- [ ] 10.2 Run `functional` on sqlite, mariadb, mysql and postgres with PHP 8.5, and verify all pass without
  deprecations
- [ ] 10.3 Run the acceptance suite, and verify all journeys pass
- [ ] 10.4 Verify that the design's mapping table (D1) matches every name used in the code, so the core move stays
  a rename

## Workflow follow-up

- Archive the change once the prototype is accepted, so its specs become the main specs under `openspec/specs/`.
- When preparing the core patch, write the core `Feature` changelog entry from the archived specs.
