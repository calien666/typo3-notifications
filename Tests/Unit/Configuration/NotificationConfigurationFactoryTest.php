<?php

declare(strict_types=1);

namespace Calien\Notifications\Tests\Unit\Configuration;

use Calien\Notifications\Configuration\NotificationConfigurationFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationExtensionNotConfiguredException;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class NotificationConfigurationFactoryTest extends UnitTestCase
{
    #[Test]
    public function defaultsApplyWhenTheExtensionIsNotConfigured(): void
    {
        $extensionConfiguration = $this->createStub(ExtensionConfiguration::class);
        $extensionConfiguration->method('get')->willThrowException(
            new ExtensionConfigurationExtensionNotConfiguredException('not configured', 1),
        );
        $subject = new NotificationConfigurationFactory($extensionConfiguration);

        $configuration = $subject->create();

        $this->assertSame(30 * 86400, $configuration->defaultLifetime);
        $this->assertSame(300, $configuration->refreshInterval);
    }

    /**
     * @param array<string, string> $settings
     */
    #[Test]
    #[DataProvider('settingsDataProvider')]
    public function settingsAreConvertedToSeconds(array $settings, int $expectedLifetime, int $expectedInterval): void
    {
        $extensionConfiguration = $this->createMock(ExtensionConfiguration::class);
        $extensionConfiguration->expects($this->once())->method('get')->with('notifications')->willReturn($settings);
        $subject = new NotificationConfigurationFactory($extensionConfiguration);

        $configuration = $subject->create();

        $this->assertSame($expectedLifetime, $configuration->defaultLifetime);
        $this->assertSame($expectedInterval, $configuration->refreshInterval);
    }

    public static function settingsDataProvider(): \Generator
    {
        yield 'custom values' => [
            'settings' => [
                'lifetime' => '7',
                'refreshInterval' => '60',
            ],
            'expectedLifetime' => 7 * 86400,
            'expectedInterval' => 60,
        ];
        yield 'missing values fall back to the defaults' => [
            'settings' => [],
            'expectedLifetime' => 30 * 86400,
            'expectedInterval' => 300,
        ];
        yield 'zero and negative values fall back to the defaults' => [
            'settings' => [
                'lifetime' => '0',
                'refreshInterval' => '-5',
            ],
            'expectedLifetime' => 30 * 86400,
            'expectedInterval' => 300,
        ];
        yield 'non-numeric values fall back to the defaults' => [
            'settings' => [
                'lifetime' => 'forever',
                'refreshInterval' => 'often',
            ],
            'expectedLifetime' => 30 * 86400,
            'expectedInterval' => 300,
        ];
        yield 'a refresh interval below 30 seconds is raised to 30' => [
            'settings' => [
                'refreshInterval' => '5',
            ],
            'expectedLifetime' => 30 * 86400,
            'expectedInterval' => 30,
        ];
    }
}
