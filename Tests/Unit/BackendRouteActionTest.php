<?php

declare(strict_types=1);

namespace Calien\Notifications\Tests\Unit;

use Calien\Notifications\BackendRouteAction;
use Calien\Notifications\Exception\MissingRouteException;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class BackendRouteActionTest extends UnitTestCase
{
    #[Test]
    public function emptyRouteIsRejected(): void
    {
        $this->expectException(MissingRouteException::class);
        $this->expectExceptionCode(1796204011);

        new BackendRouteAction('');
    }
}
