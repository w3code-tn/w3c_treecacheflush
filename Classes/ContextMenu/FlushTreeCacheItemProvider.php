<?php

declare(strict_types=1);

/*
 * This file is part of the "w3c_treecacheflush" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace W3code\W3cTreecacheflush\ContextMenu;

use TYPO3\CMS\Backend\ContextMenu\ItemProviders\AbstractProvider;
use W3code\W3cTreecacheflush\Service\TreeCacheService;

/**
 * Adds "Clear cache for this page and its subpages" to the context menu of pages.
 */
final class FlushTreeCacheItemProvider extends AbstractProvider
{
    private const LABELS = 'LLL:EXT:w3c_treecacheflush/Resources/Private/Language/locallang.xlf:';

    protected $itemsConfiguration = [
        'flushTreeCache' => [
            'type' => 'item',
            'label' => self::LABELS . 'contextMenu.label',
            'iconIdentifier' => 'w3c-treecacheflush',
            'callbackAction' => 'flushTreeCache',
        ],
    ];

    public function __construct(private readonly TreeCacheService $treeCacheService)
    {
        parent::__construct();
    }

    public function canHandle(): bool
    {
        return $this->table === 'pages';
    }

    /**
     * Lower than the PageProvider of the core, whose "clearCache" item must exist first.
     */
    public function getPriority(): int
    {
        return 55;
    }

    /**
     * @param array<string, array<string, mixed>> $items
     * @return array<string, array<string, mixed>>
     */
    public function addItems(array $items): array
    {
        $this->initDisabledItems();
        $newItems = $this->prepareItems($this->itemsConfiguration);
        $position = array_search('clearCache', array_keys($items), true);
        if ($position === false) {
            return $items + $newItems;
        }
        return array_slice($items, 0, $position + 1, true)
            + $newItems
            + array_slice($items, $position + 1, null, true);
    }

    /**
     * @return array<string, string>
     */
    protected function getAdditionalAttributes(string $itemName): array
    {
        return [
            'data-callback-module' => '@w3code/w3c_treecacheflush/context-menu-actions',
            // Shown when the server does not answer
            'data-error-title' => $this->languageService->sL(self::LABELS . 'error.title'),
            'data-error-message' => $this->languageService->sL(self::LABELS . 'error.request'),
        ];
    }

    protected function canRender(string $itemName, string $type): bool
    {
        // The item can be disabled with TSconfig (options.contextMenu.table.pages.tree.disableItems)
        return $itemName === 'flushTreeCache'
            && !in_array($itemName, $this->disabledItems, true)
            && (int)$this->identifier > 0
            && $this->treeCacheService->isAllowed($this->backendUser);
    }
}
