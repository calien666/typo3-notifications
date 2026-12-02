<?php

declare(strict_types=1);

namespace Calien\Notifications;

use TYPO3\CMS\Core\Authentication\GroupResolver;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Resolves {@see Recipients} to the uids of active backend users: not disabled, not deleted and within their
 * start and end time. Members of a group include the members of every group that has it as a subgroup.
 */
final readonly class RecipientResolver
{
    public function __construct(
        private ConnectionPool $connectionPool,
        private GroupResolver $groupResolver,
    ) {}

    /**
     * @return list<int> Sorted and unique
     */
    public function resolve(Recipients $recipients): array
    {
        $userIds = $this->activeUsers($recipients->userIds, $recipients->administrators);
        if ($recipients->groupIds !== []) {
            foreach ($this->groupResolver->findAllUsersInGroups($recipients->groupIds, 'be_groups', 'be_users') as $user) {
                $userIds[] = (int)$user['uid'];
            }
        }
        $userIds = array_unique($userIds);
        sort($userIds);
        return $userIds;
    }

    /**
     * @param list<int> $uids
     * @return list<int>
     */
    private function activeUsers(array $uids, bool $administrators): array
    {
        if ($uids === [] && !$administrators) {
            return [];
        }
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('be_users');
        $constraints = [];
        if ($uids !== []) {
            $constraints[] = $queryBuilder->expr()->in(
                'uid',
                $queryBuilder->createNamedParameter($uids, Connection::PARAM_INT_ARRAY)
            );
        }
        if ($administrators) {
            $constraints[] = $queryBuilder->expr()->eq(
                'admin',
                $queryBuilder->createNamedParameter(1, Connection::PARAM_INT)
            );
        }
        $result = $queryBuilder
            ->select('uid')
            ->from('be_users')
            ->where($queryBuilder->expr()->or(...$constraints))
            ->executeQuery();
        $userIds = [];
        while ($row = $result->fetchAssociative()) {
            $userIds[] = (int)$row['uid'];
        }
        return $userIds;
    }
}
