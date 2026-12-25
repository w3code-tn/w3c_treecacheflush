# Changelog

All notable changes to this project will be documented in this file.

---

## [14.0.0] - Unreleased

### Added
- **TYPO3 14 compatibility** The same version supports TYPO3 13.4 and 14.3.
- **French translation** of the menu item and of all messages.
- **Detailed message** The page and the number of subpages whose cache was cleared are shown.
- **Icon** of its own, to tell the item from "Clear cache for this page" of the TYPO3 core.
- **Automated tests** Functional tests for the tree, permissions and context menu (`composer test`), run by GitHub Actions on TYPO3 13 and 14 together with the coding standards.

### Changed
- **Menu item** is now shown right after "Clear cache for this page", and is called "Clear cache for this page and its subpages".
- **Performance** The page tree is read level by level: about 40 % fewer database queries for 300 pages.
- **Translations** Clearing the cache of a translated page also clears the subpages of its original page.
- **PHP 8.2** and TYPO3 13.4 are the minimum versions.

### Removed
- TSconfig file that was never loaded and referred to a missing script.

### Fixed
- **Hidden pages** Hidden and scheduled pages were skipped together with all their subpages, even visible ones.
- **Wrong success message** An error is now shown when the page is not accessible, instead of a success message.
- **Permissions** `options.clearCache.pages` was only checked to show the menu item. It is now also checked when clearing the cache.
- **AJAX route** only accepts POST requests.

## [13.0.0] - 2025-08-18

- First version, for TYPO3 13.
