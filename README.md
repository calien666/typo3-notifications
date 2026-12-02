# Notifications for TYPO3 backend users

A concept and a prototype extension for persistent notifications in the TYPO3 backend: one way for the core
and for extensions to tell a backend user something, kept in a notification center until the user has read it.
They work from anywhere, whether a backend request, a console command, a scheduler task or a handler of the
message bus.

The goal is a proposal for the TYPO3 core. This repository holds the concept to discuss with the TYPO3
Feature Unit, and an extension to try it out before anything is proposed as a core patch.

## Status

Concept phase. The concept is drafted in [Concept/](Concept/README.md); there is no usable code yet.

## Background

- Forge issue: [#111694](https://forge.typo3.org/issues/111694)
- First core patch and its review, which led to this repository:
  [review.typo3.org/c/Packages/TYPO3.CMS/+/98259](https://review.typo3.org/c/Packages/TYPO3.CMS/+/98259)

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
