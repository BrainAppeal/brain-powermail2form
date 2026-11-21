<?php

$EM_CONF['brain_powermail2form'] = [
    'title' => 'Brain Appeal powermail to EXT:form migration',
    'description' => 'Migrates powermail forms and powermail plugins to TYPO3 EXT:form definitions and form plugins',
    'category' => 'misc',
    'version' => '1.0.0',
    'state' => 'beta',
    'clearcacheonload' => true,
    'author' => 'Brain Appeal',
    'author_email' => 'dev-admin@brain-appeal.com',
    'author_company' => 'Brain Appeal GmbH',
    'constraints' => [
        'depends' => [
            'typo3' => '14.3.0-14.3.99',
            'form' => '14.3.0-14.3.99',
        ],
        'conflicts' => [
        ],
        'suggests' => [
            'brain_form_storage' => '',
        ],
    ],
    'autoload' => [
        'psr-4' => ['BrainAppeal\\Powermail2form\\' => 'Classes'],
    ],
];
