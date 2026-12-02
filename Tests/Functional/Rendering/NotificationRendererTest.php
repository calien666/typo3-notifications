<?php

declare(strict_types=1);

namespace Calien\Notifications\Tests\Functional\Rendering;

use Calien\Notifications\BackendRouteAction;
use Calien\Notifications\Notification;
use Calien\Notifications\NotificationRepository;
use Calien\Notifications\NotificationService;
use Calien\Notifications\Recipients;
use Calien\Notifications\Rendering\NotificationRenderer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class NotificationRendererTest extends FunctionalTestCase
{
    private const string LABELS = 'LLL:EXT:notifications/Tests/Functional/Fixtures/Language/messages.xlf';

    protected array $coreExtensionsToLoad = [
        'belog',
    ];

    protected array $testExtensionsToLoad = [
        'calien/notifications',
    ];

    protected array $configurationToUseInTestInstance = [
        'SYS' => [
            'locallangXMLOverride' => [
                'de' => [
                    'EXT:notifications/Tests/Functional/Fixtures/Language/messages.xlf' => [
                        'EXT:notifications/Tests/Functional/Fixtures/Language/de.messages.xlf',
                    ],
                ],
            ],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/BackendUsers.csv');
    }

    #[Test]
    public function titleIsTranslatedIntoTheLanguageOfTheReader(): void
    {
        [$german, $english] = $this->send(new Notification(title: self::LABELS . ':test.title'), 3, 10);
        $subject = $this->get(NotificationRenderer::class);

        $this->assertSame('Import abgeschlossen', $subject->render($german, $this->setUpBackendUser(3))->title);
        $this->assertSame('Import finished', $subject->render($english, $this->setUpBackendUser(10))->title);
    }

    /**
     * @param array<array-key, int|float|string|bool|null> $arguments
     */
    #[Test]
    #[DataProvider('textDataProvider')]
    public function messageIsRendered(string $message, array $arguments, string $expected): void
    {
        [$notification] = $this->send(new Notification(title: 'Title', message: $message, arguments: $arguments), 10);
        $subject = $this->get(NotificationRenderer::class);

        $this->assertSame($expected, $subject->render($notification, $this->setUpBackendUser(10))->message);
    }

    public static function textDataProvider(): \Generator
    {
        yield 'file reference with sprintf arguments' => [
            'message' => self::LABELS . ':test.created',
            'arguments' => [120, 3],
            'expected' => '120 records created, 3 failed',
        ];
        yield 'positional sprintf arguments' => [
            'message' => self::LABELS . ':test.positional',
            'arguments' => ['first', 'second'],
            'expected' => 'second before first',
        ];
        yield 'ICU arguments' => [
            'message' => self::LABELS . ':test.icu',
            'arguments' => ['count' => 5],
            'expected' => '5 records',
        ];
        yield 'translation domain notation' => [
            'message' => 'notifications.messages:action.open',
            'arguments' => [],
            'expected' => 'Open',
        ];
        yield 'plain text with a colon' => [
            'message' => 'Import finished: 120 records',
            'arguments' => [],
            'expected' => 'Import finished: 120 records',
        ];
        yield 'plain text with a URL' => [
            'message' => 'See https://example.com/import: done',
            'arguments' => [],
            'expected' => 'See https://example.com/import: done',
        ];
        yield 'reference that does not resolve' => [
            'message' => self::LABELS . ':test.missing',
            'arguments' => [],
            'expected' => self::LABELS . ':test.missing',
        ];
        yield 'too few arguments for the placeholders' => [
            'message' => self::LABELS . ':test.created',
            'arguments' => [120],
            'expected' => '%d records created, %d failed',
        ];
        yield 'empty message' => [
            'message' => '',
            'arguments' => [],
            'expected' => '',
        ];
    }

    #[Test]
    public function storedValuesArePassedOn(): void
    {
        [$notification] = $this->send(
            new Notification(title: 'Title', severity: ContextualFeedbackSeverity::ERROR, origin: 'tests.origin'),
            10,
        );
        $subject = $this->get(NotificationRenderer::class);

        $rendered = $subject->render($notification, $this->setUpBackendUser(10));

        $this->assertSame($notification->uuid, $rendered->uuid);
        $this->assertSame(ContextualFeedbackSeverity::ERROR, $rendered->severity);
        $this->assertSame('tests.origin', $rendered->origin);
        $this->assertSame(1, $rendered->occurrences);
        $this->assertSame($notification->occurred, $rendered->occurred);
        $this->assertFalse($rendered->read);
        $this->assertFalse($rendered->hasAction);
    }

    #[Test]
    public function actionToARouteWithoutModuleIsOffered(): void
    {
        [$notification] = $this->send(
            new Notification(title: 'Title', action: new BackendRouteAction('record_edit', ['edit' => ['pages' => [1 => 'edit']]])),
            10,
        );
        $subject = $this->get(NotificationRenderer::class);

        $rendered = $subject->render($notification, $this->setUpBackendUser(10));

        $this->assertTrue($rendered->hasAction);
        $this->assertSame('Open', $rendered->actionLabel);
    }

    #[Test]
    public function actionLabelIsTranslated(): void
    {
        [$notification] = $this->send(
            new Notification(title: 'Title', action: new BackendRouteAction('record_edit', [], self::LABELS . ':test.title')),
            3,
        );
        $subject = $this->get(NotificationRenderer::class);

        $this->assertSame('Import abgeschlossen', $subject->render($notification, $this->setUpBackendUser(3))->actionLabel);
    }

    #[Test]
    public function actionToAnAccessibleModuleIsOffered(): void
    {
        [$notification] = $this->send(new Notification(title: 'Title', action: new BackendRouteAction('system_log')), 1);
        $subject = $this->get(NotificationRenderer::class);

        $this->assertTrue($subject->render($notification, $this->setUpBackendUser(1))->hasAction);
    }

    #[Test]
    public function actionToAModuleWithoutAccessIsHidden(): void
    {
        [$notification] = $this->send(new Notification(title: 'Title', action: new BackendRouteAction('system_log')), 10);
        $subject = $this->get(NotificationRenderer::class);

        $this->assertFalse($subject->render($notification, $this->setUpBackendUser(10))->hasAction);
    }

    #[Test]
    public function actionToARemovedRouteIsHidden(): void
    {
        [$notification] = $this->send(new Notification(title: 'Title', action: new BackendRouteAction('removed_extension_route')), 1);
        $subject = $this->get(NotificationRenderer::class);

        $this->assertFalse($subject->render($notification, $this->setUpBackendUser(1))->hasAction);
    }

    /**
     * @return list<\Calien\Notifications\StoredNotification>
     */
    private function send(Notification $notification, int ...$userIds): array
    {
        $uuids = $this->get(NotificationService::class)->notify($notification, Recipients::users(...$userIds));
        $repository = $this->get(NotificationRepository::class);
        $notifications = [];
        foreach ($uuids as $index => $uuid) {
            $stored = $repository->findOneForUser($uuid, $userIds[$index]);
            $this->assertNotNull($stored);
            $notifications[] = $stored;
        }
        return $notifications;
    }
}
