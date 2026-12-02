<?php

declare(strict_types=1);

namespace Calien\Notifications\Tests\Unit;

use Calien\Notifications\Exception\InvalidRecipientException;
use Calien\Notifications\Recipients;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class RecipientsTest extends UnitTestCase
{
    #[Test]
    public function usersGroupsAndAdministratorsCanBeCombined(): void
    {
        $subject = Recipients::users(3, 5)->with(Recipients::groups(2))->with(Recipients::administrators());

        $this->assertSame([3, 5], $subject->userIds);
        $this->assertSame([2], $subject->groupIds);
        $this->assertTrue($subject->administrators);
        $this->assertFalse($subject->isEmpty());
    }

    #[Test]
    public function combiningRemovesDuplicateUids(): void
    {
        $subject = Recipients::users(3, 3)->with(Recipients::users(3, 5));

        $this->assertSame([3, 5], $subject->userIds);
    }

    #[Test]
    public function noUidsMeansNoRecipients(): void
    {
        $this->assertTrue(Recipients::users()->isEmpty());
        $this->assertTrue(Recipients::groups()->isEmpty());
    }

    #[Test]
    public function nonPositiveUidIsRejected(): void
    {
        $this->expectException(InvalidRecipientException::class);
        $this->expectExceptionCode(1796204010);

        Recipients::users(0);
    }
}
