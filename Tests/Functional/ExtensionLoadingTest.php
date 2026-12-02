<?php

declare(strict_types=1);

namespace Calien\Notifications\Tests\Functional;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Package\PackageManager;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * TYPO3 v15 refuses to load an extension whose composer.json lacks the version or the
 * "providesPackages" definition. This test fails before any other one, if the package
 * metadata is incomplete.
 */
final class ExtensionLoadingTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'calien/notifications',
    ];

    #[Test]
    public function extensionIsActive(): void
    {
        $this->assertTrue($this->get(PackageManager::class)->isPackageActive('notifications'));
    }
}
