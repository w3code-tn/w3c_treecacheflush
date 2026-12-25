<?php

declare(strict_types=1);

/*
 * This file is part of the "w3c_treecacheflush" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace W3code\W3cTreecacheflush\Tests\Functional\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Backend\Routing\Router;
use TYPO3\CMS\Core\Cache\Backend\TransientMemoryBackend;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Http\ServerRequest;
use W3code\W3cTreecacheflush\Controller\FlushController;
use W3code\W3cTreecacheflush\Tests\Functional\AbstractTreeCacheTestCase;

final class FlushControllerTest extends AbstractTreeCacheTestCase
{
    /** @var list<int> */
    private array $flushedPages = [];

    protected function setUp(): void
    {
        parent::setUp();
        $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['clearCachePostProc']['test']
            = function (array $parameters): void {
                $this->flushedPages[] = (int)$parameters['cacheCmd'];
            };
    }

    /**
     * @return iterable<string, array{int, int, list<int>, string}>
     */
    public static function flushDataProvider(): iterable
    {
        yield 'admin, whole site' => [self::ADMIN, 1, [1, 2, 3, 4, 5, 6, 8, 9], 'The cache of "Root" and 7 subpages has been cleared.'];
        yield 'editor, without the pages of the admins' => [self::EDITOR, 1, [1, 2, 3, 4, 5, 6], 'The cache of "Root" and 5 subpages has been cleared.'];
        yield 'one subpage' => [self::EDITOR, 2, [2, 3], 'The cache of "News" and 1 subpage has been cleared.'];
        yield 'below a hidden page' => [self::EDITOR, 4, [4, 5], 'The cache of "Hidden" and 1 subpage has been cleared.'];
        yield 'no subpage' => [self::EDITOR, 3, [3], 'The cache of "Archive" has been cleared. It has no subpages you can access.'];
        yield 'translation' => [self::EDITOR, 10, [2, 3], 'The cache of "News" and 1 subpage has been cleared.'];
    }

    /**
     * @param list<int> $expectedPages
     */
    #[Test]
    #[DataProvider('flushDataProvider')]
    public function pageAndSubpagesAreFlushed(int $user, int $uid, array $expectedPages, string $message): void
    {
        $this->logIn($user);

        $result = $this->flush(['id' => $uid]);

        sort($this->flushedPages);
        self::assertSame($expectedPages, $this->flushedPages);
        self::assertSame(['success' => true, 'title' => 'Cache cleared', 'message' => $message], $result);
    }

    #[Test]
    public function onlyCacheEntriesOfTheTreeAreRemoved(): void
    {
        $this->logIn(self::ADMIN);
        // The testing framework disables the page cache: use another one of the same group
        $cacheManager = $this->get(CacheManager::class);
        $cacheManager->setCacheConfigurations($GLOBALS['TYPO3_CONF_VARS']['SYS']['caching']['cacheConfigurations'] + [
            'treecacheflush_test' => ['backend' => TransientMemoryBackend::class, 'groups' => ['pages']],
        ]);
        $cache = $cacheManager->getCache('treecacheflush_test');
        foreach ([1, 2, 3, 11] as $uid) {
            $cache->set('page' . $uid, ['content'], ['pageId_' . $uid]);
        }

        $this->flush(['id' => 2]);

        self::assertTrue($cache->has('page1'));
        self::assertFalse($cache->has('page2'));
        self::assertFalse($cache->has('page3'));
        self::assertTrue($cache->has('page11'));
    }

    /**
     * @return iterable<string, array{int, mixed}>
     */
    public static function inaccessiblePageDataProvider(): iterable
    {
        yield 'no parameter' => [self::ADMIN, null];
        yield 'root of the installation' => [self::ADMIN, ['id' => 0]];
        yield 'negative uid' => [self::ADMIN, ['id' => -1]];
        yield 'unknown page' => [self::ADMIN, ['id' => 999]];
        yield 'deleted page' => [self::ADMIN, ['id' => 7]];
        yield 'page of the admins' => [self::EDITOR, ['id' => 8]];
        yield 'page not in the mounts' => [self::EDITOR, ['id' => 11]];
    }

    #[Test]
    #[DataProvider('inaccessiblePageDataProvider')]
    public function inaccessiblePageIsReported(int $user, mixed $body): void
    {
        $this->logIn($user);

        $result = $this->flush($body);

        self::assertFalse($result['success']);
        self::assertSame('This page does not exist or you do not have access to it.', $result['message']);
        self::assertSame([], $this->flushedPages);
    }

    #[Test]
    public function editorWithoutCachePermissionIsRefused(): void
    {
        $this->setGroupTsConfig('options.clearCache.pages = 0');
        $this->logIn(self::EDITOR);

        $result = $this->flush(['id' => 1]);

        self::assertFalse($result['success']);
        self::assertSame('You are not allowed to clear the page cache.', $result['message']);
        self::assertSame([], $this->flushedPages);
    }

    #[Test]
    public function messagesAreTranslatedToFrench(): void
    {
        $this->logIn(self::EDITOR, 'fr');

        $result = $this->flush(['id' => 1]);

        self::assertSame('Cache effacé', $result['title']);
        self::assertSame('Le cache de « Root » et de 5 sous-pages a été effacé.', $result['message']);
    }

    #[Test]
    public function routeOnlyAcceptsPost(): void
    {
        $route = $this->get(Router::class)->getRoute('ajax_w3c_treecacheflush_flush');

        self::assertSame(['POST'], $route?->getMethods());
    }

    /**
     * @return array{success: bool, title: string, message: string}
     */
    private function flush(mixed $body): array
    {
        $request = (new ServerRequest('https://example.com/', 'POST'))->withParsedBody($body);
        $response = $this->get(FlushController::class)->flushAction($request);
        return json_decode((string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }
}
