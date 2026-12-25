<?php

declare(strict_types=1);

/*
 * This file is part of the "w3c_treecacheflush" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace W3code\W3cTreecacheflush\Tests\Functional\ContextMenu;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Backend\ContextMenu\ContextMenu;
use W3code\W3cTreecacheflush\Tests\Functional\AbstractTreeCacheTestCase;

final class FlushTreeCacheItemProviderTest extends AbstractTreeCacheTestCase
{
    #[Test]
    public function itemFollowsTheCoreItem(): void
    {
        $this->logIn(self::EDITOR);

        $items = $this->getItems('pages', '1');

        $names = array_keys($items);
        self::assertSame('flushTreeCache', $names[array_search('clearCache', $names, true) + 1]);
        self::assertSame('Clear cache for this page and its subpages', $items['flushTreeCache']['label']);
        self::assertStringContainsString('data-identifier="w3c-treecacheflush"', $items['flushTreeCache']['icon']);
        self::assertSame('Cache not cleared', $items['flushTreeCache']['additionalAttributes']['data-error-title']);
    }

    #[Test]
    public function labelIsTranslatedToFrench(): void
    {
        $this->logIn(self::ADMIN, 'fr');

        self::assertSame(
            'Effacer le cache de cette page et de ses sous-pages',
            $this->getItems('pages', '1')['flushTreeCache']['label']
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function noItemTsConfigDataProvider(): iterable
    {
        yield 'no cache permission' => ['options.clearCache.pages = 0'];
        yield 'item disabled' => ["options.clearCache.pages = 1\noptions.contextMenu.table.pages.tree.disableItems = flushTreeCache"];
    }

    #[Test]
    #[DataProvider('noItemTsConfigDataProvider')]
    public function itemIsHiddenByTsConfig(string $tsConfig): void
    {
        $this->setGroupTsConfig($tsConfig);
        $this->logIn(self::EDITOR);

        $items = $this->getItems('pages', '1');

        self::assertArrayHasKey('history', $items);
        self::assertArrayNotHasKey('flushTreeCache', $items);
    }

    #[Test]
    public function itemIsOnlyShownForPages(): void
    {
        $this->logIn(self::ADMIN);

        self::assertArrayNotHasKey('flushTreeCache', $this->getItems('be_users', '2'));
        self::assertArrayNotHasKey('flushTreeCache', $this->getItems('pages', '0'));
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function getItems(string $table, string $identifier): array
    {
        return $this->get(ContextMenu::class)->getItems($table, $identifier, 'tree');
    }
}
