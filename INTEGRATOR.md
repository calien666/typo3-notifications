# Notifications: integration

How to install and configure the notifications for TYPO3 backend users. For the API used by extensions, see
[DEVELOPER.md](DEVELOPER.md).

## Installation

```bash
composer require calien/notifications
```

The extension requires TYPO3 v15. After installing, update the database schema, for example with
`vendor/bin/typo3 extension:setup`, to create the table `tx_notifications_notification`.

`typo3/cms-scheduler` is optional. With the scheduler installed, expired notifications are removed by the table
garbage collection task; without it, they stay in the table but are never shown.

## Configuration

The settings are found in the Install Tool under **Settings > Extension Configuration > notifications**, or in
`config/system/settings.php` under `$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['notifications']`.

| Setting | Default | Effect |
| :--- | :--- | :--- |
| `lifetime` | `30` | Days a notification is kept after its last occurrence, read or not. A sender can set a shorter lifetime for a single notification. |
| `refreshInterval` | `300` | Seconds after which an open backend refreshes the unread count, so notifications sent from the command line or a worker appear without a page load. The minimum is 30. |

Invalid values, such as zero or text, fall back to the default.
