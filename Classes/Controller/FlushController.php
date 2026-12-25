<?php

declare(strict_types=1);

/*
 * This file is part of the "w3c_treecacheflush" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace W3code\W3cTreecacheflush\Controller;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Localization\LanguageService;
use W3code\W3cTreecacheflush\Service\TreeCacheService;

#[AsController]
final class FlushController
{
    private const LABELS = 'LLL:EXT:w3c_treecacheflush/Resources/Private/Language/locallang.xlf:';

    public function __construct(private readonly TreeCacheService $treeCacheService) {}

    public function flushAction(ServerRequestInterface $request): ResponseInterface
    {
        $user = $this->getBackendUser();
        if (!$this->treeCacheService->isAllowed($user)) {
            return $this->respond(false, $this->translate('error.notAllowed'));
        }

        $parsedBody = $request->getParsedBody();
        $uid = is_array($parsedBody) ? (int)($parsedBody['id'] ?? 0) : 0;
        $page = $this->treeCacheService->getAccessiblePage($uid, $user);
        if ($page === null) {
            return $this->respond(false, $this->translate('error.pageNotAccessible'));
        }

        $subpages = $this->treeCacheService->flush((int)$page['uid'], $user) - 1;
        $label = match ($subpages) {
            0 => 'success.page',
            1 => 'success.oneSubpage',
            default => 'success.subpages',
        };
        return $this->respond(
            true,
            sprintf($this->translate($label), BackendUtility::getRecordTitle('pages', $page), $subpages)
        );
    }

    /**
     * Like the core, answers with status 200 so that the message reaches the user.
     */
    private function respond(bool $success, string $message): ResponseInterface
    {
        return new JsonResponse([
            'success' => $success,
            'title' => $this->translate($success ? 'success.title' : 'error.title'),
            'message' => $message,
        ]);
    }

    private function translate(string $key): string
    {
        return $this->getLanguageService()->sL(self::LABELS . $key);
    }

    private function getBackendUser(): BackendUserAuthentication
    {
        return $GLOBALS['BE_USER'];
    }

    private function getLanguageService(): LanguageService
    {
        return $GLOBALS['LANG'];
    }
}
