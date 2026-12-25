<?php

declare(strict_types=1);

/*
 * This file is part of the "w3c_treecacheflush" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace W3code\W3cTreecacheflush\Tests\Functional;

use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

abstract class AbstractTreeCacheTestCase extends FunctionalTestCase
{
    protected const ADMIN = 1;
    protected const EDITOR = 2;

    protected array $testExtensionsToLoad = ['w3code/w3c_treecacheflush'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/Fixtures/Pages.csv');
    }

    protected function logIn(int $user, string $language = 'en'): void
    {
        $this->setUpBackendUser($user);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->create($language);
    }

    /**
     * To be called before logIn().
     */
    protected function setGroupTsConfig(string $tsConfig): void
    {
        $this->getConnectionPool()->getConnectionForTable('be_groups')
            ->update('be_groups', ['TSconfig' => $tsConfig], ['uid' => 1]);
    }
}
