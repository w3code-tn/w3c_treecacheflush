<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'Tree Cache Flush',
    'description' => 'Clears the cache of a page and all its subpages from the context menu of the page tree.',
    'category' => 'be',
    'author' => 'Mehdi Guermazi',
    'author_email' => 'mehdi.guermazi@w3code.tn',
    'author_company' => 'W3code',
    'state' => 'stable',
    'version' => '14.0.0',
    'constraints' => [
        'depends' => [
            'typo3' => '13.4.0-14.3.99',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
];
