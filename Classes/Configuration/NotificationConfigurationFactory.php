<?php

declare(strict_types=1);

namespace Calien\Notifications\Configuration;

use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationExtensionNotConfiguredException;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationPathDoesNotExistException;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;

/**
 * Reads the extension configuration into a {@see NotificationConfiguration}. Missing or invalid values fall back
 * to the defaults, so a broken setting never stops notifications.
 */
final readonly class NotificationConfigurationFactory
{
    private const int DEFAULT_LIFETIME_DAYS = 30;
    private const int DEFAULT_REFRESH_INTERVAL = 300;
    private const int MINIMUM_REFRESH_INTERVAL = 30;

    public function __construct(
        private ExtensionConfiguration $extensionConfiguration,
    ) {}

    public function create(): NotificationConfiguration
    {
        try {
            $settings = $this->extensionConfiguration->get('notifications');
        } catch (ExtensionConfigurationExtensionNotConfiguredException|ExtensionConfigurationPathDoesNotExistException) {
            $settings = [];
        }
        if (!is_array($settings)) {
            $settings = [];
        }
        $lifetimeDays = $this->positiveInteger($settings['lifetime'] ?? null) ?? self::DEFAULT_LIFETIME_DAYS;
        $refreshInterval = $this->positiveInteger($settings['refreshInterval'] ?? null) ?? self::DEFAULT_REFRESH_INTERVAL;

        return new NotificationConfiguration(
            defaultLifetime: $lifetimeDays * 86400,
            refreshInterval: max($refreshInterval, self::MINIMUM_REFRESH_INTERVAL),
        );
    }

    private function positiveInteger(mixed $value): ?int
    {
        if (!is_numeric($value) || (int)$value <= 0) {
            return null;
        }
        return (int)$value;
    }
}
