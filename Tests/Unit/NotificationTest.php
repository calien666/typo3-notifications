<?php

declare(strict_types=1);

namespace Calien\Notifications\Tests\Unit;

use Calien\Notifications\BackendRouteAction;
use Calien\Notifications\Exception\InvalidArgumentsException;
use Calien\Notifications\Exception\InvalidLifetimeException;
use Calien\Notifications\Exception\MissingTitleException;
use Calien\Notifications\Exception\ValueTooLongException;
use Calien\Notifications\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class NotificationTest extends UnitTestCase
{
    #[Test]
    public function defaultsAreApplied(): void
    {
        $subject = new Notification(title: 'Import finished');

        $this->assertSame('Import finished', $subject->title);
        $this->assertSame('', $subject->message);
        $this->assertSame([], $subject->arguments);
        $this->assertSame(ContextualFeedbackSeverity::INFO, $subject->severity);
        $this->assertNull($subject->action);
        $this->assertSame('', $subject->origin);
        $this->assertSame('', $subject->key);
        $this->assertNull($subject->lifetime);
    }

    #[Test]
    public function allValuesAreKept(): void
    {
        $action = new BackendRouteAction('record_edit', ['edit' => ['pages' => [1 => 'edit']]], 'Open');
        $subject = new Notification(
            title: 'LLL:EXT:my_extension/Resources/Private/Language/locallang.xlf:title',
            message: 'notifications.messages:import.finished',
            arguments: [120, 3],
            severity: ContextualFeedbackSeverity::OK,
            action: $action,
            origin: 'my_extension.import',
            key: 'my_extension.import.42',
            lifetime: 86400,
        );

        $this->assertSame([120, 3], $subject->arguments);
        $this->assertSame(ContextualFeedbackSeverity::OK, $subject->severity);
        $this->assertSame($action, $subject->action);
        $this->assertSame('my_extension.import', $subject->origin);
        $this->assertSame('my_extension.import.42', $subject->key);
        $this->assertSame(86400, $subject->lifetime);
    }

    #[Test]
    public function emptyTitleIsRejected(): void
    {
        $this->expectException(MissingTitleException::class);
        $this->expectExceptionCode(1796204005);

        new Notification(title: '  ');
    }

    #[Test]
    public function tooLongOriginIsRejected(): void
    {
        $this->expectException(ValueTooLongException::class);
        $this->expectExceptionCode(1796204006);

        new Notification(title: 'Title', origin: str_repeat('o', 101));
    }

    #[Test]
    public function tooLongKeyIsRejected(): void
    {
        $this->expectException(ValueTooLongException::class);
        $this->expectExceptionCode(1796204007);

        new Notification(title: 'Title', key: str_repeat('k', 101));
    }

    #[Test]
    public function nonPositiveLifetimeIsRejected(): void
    {
        $this->expectException(InvalidLifetimeException::class);
        $this->expectExceptionCode(1796204008);

        new Notification(title: 'Title', lifetime: 0);
    }

    #[Test]
    #[DataProvider('nonScalarArgumentsDataProvider')]
    public function nonScalarArgumentsAreRejected(string $json): void
    {
        $this->expectException(InvalidArgumentsException::class);
        $this->expectExceptionCode(1796204009);

        new Notification(title: 'Title', arguments: json_decode($json, true, 512, JSON_THROW_ON_ERROR));
    }

    public static function nonScalarArgumentsDataProvider(): \Generator
    {
        yield 'list' => [
            'json' => '{"list": [1, 2]}',
        ];
        yield 'object' => [
            'json' => '{"object": {"a": 1}}',
        ];
    }
}
