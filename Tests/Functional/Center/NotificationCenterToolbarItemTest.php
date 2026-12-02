<?php

declare(strict_types=1);

namespace Calien\Notifications\Tests\Functional\Center;

use Calien\Notifications\Notification;
use Calien\Notifications\NotificationService;
use Calien\Notifications\Recipients;
use Calien\Notifications\ToolbarItems\NotificationCenterToolbarItem;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Backend\Backend\ToolbarItems\SystemInformationToolbarItem;
use TYPO3\CMS\Backend\Toolbar\ToolbarItemsRegistry;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class NotificationCenterToolbarItemTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'calien/notifications',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/BackendUsers.csv');
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($this->setUpBackendUser(10));
    }

    #[Test]
    public function itemIsRegisteredNextToSystemInformation(): void
    {
        $items = $this->get(ToolbarItemsRegistry::class)->getToolbarItems();
        $classes = array_map(static fn(object $item): string => $item::class, $items);

        $this->assertContains(NotificationCenterToolbarItem::class, $classes);
        $subject = $this->get(NotificationCenterToolbarItem::class);
        $this->assertGreaterThan($this->get(SystemInformationToolbarItem::class)->getIndex(), $subject->getIndex());
        $this->assertTrue($subject->checkAccess());
        $this->assertTrue($subject->hasDropDown());
    }

    #[Test]
    public function itemShowsTheUnreadCount(): void
    {
        $service = $this->get(NotificationService::class);
        $service->notify(new Notification(title: 'One'), Recipients::users(10));
        $service->notify(new Notification(title: 'Two'), Recipients::users(10));
        $subject = $this->get(NotificationCenterToolbarItem::class);
        $subject->setRequest($this->request());

        $html = $subject->getItem();

        $this->assertMatchesRegularExpression('/data-notification-center-badge[^>]*>\s*2\s*</', $html);
        $this->assertStringContainsString('2 unread notifications', $html);
    }

    #[Test]
    public function itemShowsNoCountWithoutUnreadNotifications(): void
    {
        $subject = $this->get(NotificationCenterToolbarItem::class);
        $subject->setRequest($this->request());

        $html = $subject->getItem();

        $this->assertMatchesRegularExpression('/<span[^>]*hidden[^>]*data-notification-center-badge|<span[^>]*data-notification-center-badge[^>]*hidden/', $html);
    }

    #[Test]
    public function dropDownHoldsTheNotificationCenter(): void
    {
        $subject = $this->get(NotificationCenterToolbarItem::class);
        $subject->setRequest($this->request());

        $this->assertStringContainsString('<calien-notification-center', $subject->getDropDown());
    }

    private function request(): ServerRequest
    {
        $request = new ServerRequest('https://localhost/typo3/main')
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE);
        return $request->withAttribute('normalizedParams', NormalizedParams::createFromRequest($request));
    }
}
