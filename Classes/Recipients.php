<?php

declare(strict_types=1);

namespace Calien\Notifications;

use Calien\Notifications\Exception\InvalidRecipientException;

/**
 * The recipients of a sending: backend users and groups by uid, and all administrators. Groups and administrators
 * are resolved to their active users when the notification is sent.
 */
final readonly class Recipients
{
    /**
     * @param list<int> $userIds
     * @param list<int> $groupIds
     */
    private function __construct(
        public array $userIds,
        public array $groupIds,
        public bool $administrators,
    ) {}

    public static function users(int ...$uids): self
    {
        return new self(self::validUids($uids), [], false);
    }

    public static function groups(int ...$uids): self
    {
        return new self([], self::validUids($uids), false);
    }

    public static function administrators(): self
    {
        return new self([], [], true);
    }

    public function with(self $other): self
    {
        return new self(
            self::validUids([...$this->userIds, ...$other->userIds]),
            self::validUids([...$this->groupIds, ...$other->groupIds]),
            $this->administrators || $other->administrators,
        );
    }

    public function isEmpty(): bool
    {
        return $this->userIds === [] && $this->groupIds === [] && !$this->administrators;
    }

    /**
     * @param array<int> $uids
     * @return list<int>
     */
    private static function validUids(array $uids): array
    {
        foreach ($uids as $uid) {
            if ($uid <= 0) {
                throw new InvalidRecipientException(sprintf('A recipient uid must be positive, %d given.', $uid), 1796204010);
            }
        }
        return array_values(array_unique($uids));
    }
}
