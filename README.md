# w3c_treecacheflush

## Français

Extension TYPO3 permettant d'effacer le cache d'une page et de toutes ses sous-pages depuis le menu contextuel de l'arborescence.

### Installation

```bash
composer require w3code/w3c_treecacheflush
```

| Version | TYPO3 | PHP |
|---|---|---|
| 14.0 | 13.4 et 14.3 | 8.2 à 8.4 |
| 13.0 | 13 | |

### Utilisation

1. Dans le backend TYPO3, faites un clic droit sur une page de l'arborescence.
2. Choisissez « Effacer le cache de cette page et de ses sous-pages ».
3. Un message indique la page et le nombre de sous-pages dont le cache a été effacé.

Les pages masquées ou programmées sont incluses, car leurs sous-pages peuvent être visibles. Le cache des traductions est effacé avec celui de la page d'origine.

### Droits des utilisateurs

Les administrateurs ont toujours accès à cette action. Pour les éditeurs, ajoutez cette ligne au TSconfig de leur groupe ou de leur compte (c'est aussi le réglage de l'action « Effacer le cache de cette page » de TYPO3) :

```
options.clearCache.pages = 1
```

Les pages auxquelles l'éditeur n'a pas accès sont ignorées, ainsi que leurs sous-pages.

Pour masquer cette action dans l'arborescence :

```
options.contextMenu.table.pages.tree.disableItems := addToList(flushTreeCache)
```

### Tests

```bash
composer install
composer test
```

Les tests fonctionnels utilisent SQLite : aucune base de données à configurer.

### Support

Pour toute question, ouvrez une issue sur [GitHub](https://github.com/w3code-tn/w3c_treecacheflush/issues). Les changements de chaque version sont dans le [changelog](CHANGELOG.md).

### Licence

Cette extension est sous licence GNU GPL v2 ou ultérieure.

### Auteur

Développé par [W3code](https://www.w3code.tn/), agence TYPO3 à Tunis et à Québec.

---

## English

TYPO3 extension to clear the cache of a page and all its subpages from the context menu of the page tree.

### Installation

```bash
composer require w3code/w3c_treecacheflush
```

| Version | TYPO3 | PHP |
|---|---|---|
| 14.0 | 13.4 and 14.3 | 8.2 to 8.4 |
| 13.0 | 13 | |

### Usage

1. In the TYPO3 backend, right-click a page in the page tree.
2. Choose "Clear cache for this page and its subpages".
3. A message shows the page and the number of subpages whose cache was cleared.

Hidden and scheduled pages are included, because their subpages can be visible. The cache of the translations is cleared with the one of the original page.

### User permissions

Administrators can always use this action. For editors, add this line to the TSconfig of their group or account (it is also the setting of the "Clear cache for this page" action of TYPO3):

```
options.clearCache.pages = 1
```

Pages the editor has no access to are skipped, together with their subpages.

To hide this action in the page tree:

```
options.contextMenu.table.pages.tree.disableItems := addToList(flushTreeCache)
```

### Tests

```bash
composer install
composer test
```

The functional tests use SQLite: no database has to be set up.

### Support

For questions, please open an issue on [GitHub](https://github.com/w3code-tn/w3c_treecacheflush/issues). The changes of each version are in the [changelog](CHANGELOG.md).

### License

This extension is licensed under GNU GPL v2 or later.

### Author

Developed by [W3code](https://www.w3code.tn/en/), a TYPO3 agency in Tunis and Quebec City.
