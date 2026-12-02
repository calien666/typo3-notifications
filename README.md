# Notifications for TYPO3 backend users

A concept and a prototype extension for persistent notifications in the TYPO3 backend: one way for the core
and for extensions to tell a backend user something, kept in a notification center until the user has read it.
They work from anywhere, whether a backend request, a console command, a scheduler task or a handler of the
message bus.

The goal is a proposal for the TYPO3 core. This repository holds the concept to discuss with the TYPO3
Feature Unit, and an extension to try it out before anything is proposed as a core patch.

## Status

Prototype. The concept is drafted in [Concept/](Concept/README.md), the specification of the prototype in
[openspec/](openspec/changes/add-backend-user-notifications/).

## Background

- Forge issue: [#111694](https://forge.typo3.org/issues/111694)
- First core patch and its review, which led to this repository:
  [review.typo3.org/c/Packages/TYPO3.CMS/+/98259](https://review.typo3.org/c/Packages/TYPO3.CMS/+/98259)

## Using the notification center

New notifications appear as a short message in the corner of the backend the next time you open a page or a module.
They stay in the notification center, so you can read them again later.

1. Click the bell in the toolbar. The number on it counts your unread notifications.
2. The list shows your notifications, the most recent first. Unread ones are marked **Unread**. A notification that
   occurred several times shows how often, and when it last occurred.
3. Click the link of a notification to open what it is about, for example a record or a module. This marks it as
   read.
4. Use **Mark as read** or **Mark as unread** on a notification, or **Mark all as read** at the top.
5. Use **Delete** to remove a notification, or **Delete read** at the top to remove all read ones.

Good to know:

- Only you see your notifications, administrators included.
- Notifications are removed automatically after some time, by default 30 days after they last occurred.
- With several new notifications at once, the five most recent ones get their own message, and one more message
  counts the rest.

## Requirements

TYPO3 v15.

## Development

All tools run in containers through `Build/Scripts/runTests.sh`, derived from the runner of the TYPO3 core;
neither PHP, Composer nor Node.js are needed on the host. Docker or Podman is.

```bash
Build/Scripts/runTests.sh -s composerInstall
Build/Scripts/runTests.sh -s cgl -n
Build/Scripts/runTests.sh -s phpstan
Build/Scripts/runTests.sh -s unit
Build/Scripts/runTests.sh -s functional -d postgres
Build/Scripts/runTests.sh -s e2e
```

`Build/Scripts/runTests.sh -h` lists all suites and options.

## License

GPL-2.0-or-later, see [LICENSE](LICENSE).
