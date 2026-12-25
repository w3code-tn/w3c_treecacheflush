<?php

declare(strict_types=1);

/*
 * This file is part of the "w3c_treecacheflush" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace W3code\W3cTreecacheflush\Service;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\WorkspaceRestriction;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Type\Bitmask\Permission;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Clears the cache of a page and all its subpages.
 */
final class TreeCacheService
{
    private const PAGES_PER_QUERY = 500;

    public function __construct(private readonly ConnectionPool $connectionPool) {}

    /**
     * Same rule as the "Clear cache" item of the TYPO3 core.
     */
    public function isAllowed(BackendUserAuthentication $user): bool
    {
        return $user->isAdmin() || ($user->getTSConfig()['options.']['clearCache.']['pages'] ?? false);
    }

    /**
     * Returns the page if the user can see it, in the default language: the cache
     * of the translations is tagged with the uid of the default language page.
     *
     * @return array<string, mixed>|null
     */
    public function getAccessiblePage(int $uid, BackendUserAuthentication $user): ?array
    {
        if ($uid <= 0) {
            return null;
        }
        $permissionClause = $user->getPagePermsClause(Permission::PAGE_SHOW);
        $page = BackendUtility::readPageAccess($uid, $permissionClause);
        if (is_array($page) && (int)($page['l10n_parent'] ?? 0) > 0) {
            $page = BackendUtility::readPageAccess((int)$page['l10n_parent'], $permissionClause);
        }
        if (!is_array($page) || !$user->doesUserHaveAccess($page, Permission::PAGE_SHOW)) {
            return null;
        }
        return $page;
    }

    /**
     * Returns the number of pages whose cache was cleared.
     */
    public function flush(int $rootUid, BackendUserAuthentication $user): int
    {
        $uids = $this->getTreeUids($rootUid, $user);
        // The DataHandler calls the "clearCachePostProc" hooks of other extensions
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start([], [], $user);
        foreach ($uids as $uid) {
            $dataHandler->clear_cacheCmd($uid);
        }
        return count($uids);
    }

    /**
     * Reads the tree level by level. Hidden and scheduled pages are included, because
     * their subpages can be visible. Pages the user cannot see are left out, together
     * with their subpages, which TYPO3 does not give access to either.
     *
     * @return list<int>
     */
    private function getTreeUids(int $rootUid, BackendUserAuthentication $user): array
    {
        $permissionClause = $user->getPagePermsClause(Permission::PAGE_SHOW);
        $uids = [$rootUid => $rootUid];
        $level = [$rootUid];
        while ($level !== []) {
            $children = [];
            foreach (array_chunk($level, self::PAGES_PER_QUERY) as $parentUids) {
                $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
                $queryBuilder->getRestrictions()->removeAll()
                    ->add(GeneralUtility::makeInstance(DeletedRestriction::class))
                    ->add(GeneralUtility::makeInstance(WorkspaceRestriction::class, 0));
                $found = $queryBuilder
                    ->select('uid')
                    ->from('pages')
                    ->where(
                        $queryBuilder->expr()->in(
                            'pid',
                            $queryBuilder->createNamedParameter($parentUids, Connection::PARAM_INT_ARRAY)
                        ),
                        $queryBuilder->expr()->eq('sys_language_uid', 0),
                        $permissionClause
                    )
                    ->orderBy('uid')
                    ->executeQuery()
                    ->fetchFirstColumn();
                foreach ($found as $uid) {
                    $uid = (int)$uid;
                    if (!isset($uids[$uid])) {
                        $uids[$uid] = $uid;
                        $children[] = $uid;
                    }
                }
            }
            $level = $children;
        }
        return array_values($uids);
    }
}
