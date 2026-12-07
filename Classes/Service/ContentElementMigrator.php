<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Service;

use TYPO3\CMS\Core\Configuration\FlexForm\FlexFormTools;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Converts a powermail plugin content element into an EXT:form plugin pointing to the new form,
 * optionally with finisher overrides ("Override finisher settings").
 *
 * Several DataHandler passes are needed because the FlexForm data structure is resolved from
 * the *current* record: the CType has to be switched before the EXT:form FlexForm can be written,
 * and the finisher sheets only exist once "settings.overrideFinishers" is stored.
 */
final readonly class ContentElementMigrator
{
    public const CTYPE_FORM = 'form_formframework';

    /** FlexForm sheets of the powermail plugin that are removed after the migration */
    private const POWERMAIL_SHEETS = ['main', 'receiver', 'sender', 'thx'];

    public function __construct(
        private ConnectionPool $connectionPool,
        private FlexFormTools $flexFormTools,
    ) {}

    /**
     * @param array<string, array<string, array{section: bool, value: mixed, itemKey?: string, itemValue?: string, container?: string}>> $finisherOverrides
     *        see FinisherOverrideResolver::resolve()
     */
    public function migrate(
        int $contentElementUid,
        string $persistenceIdentifier,
        string $formIdentifier,
        string $prototypeName = 'standard',
        array $finisherOverrides = [],
    ): void {
        $this->process($contentElementUid, ['CType' => self::CTYPE_FORM]);

        $mainSheet = [
            'settings.persistenceIdentifier' => ['vDEF' => $persistenceIdentifier],
            'settings.overrideFinishers' => ['vDEF' => $finisherOverrides === [] ? '0' : '1'],
        ];
        $this->process($contentElementUid, ['pi_flexform' => ['data' => ['sDEF' => ['lDEF' => $mainSheet]]]]);

        if ($finisherOverrides !== []) {
            $sheets = ['sDEF' => ['lDEF' => $mainSheet]];
            foreach ($finisherOverrides as $finisherIdentifier => $options) {
                $sheetIdentifier = $this->buildSheetIdentifier($persistenceIdentifier, $prototypeName, $formIdentifier, $finisherIdentifier);
                foreach ($options as $option => $spec) {
                    $fieldName = 'settings.finishers.' . $finisherIdentifier . '.' . $option;
                    $sheets[$sheetIdentifier]['lDEF'][$fieldName] = $spec['section']
                        ? ['el' => $this->buildSectionItems($spec)]
                        : ['vDEF' => $spec['value']];
                }
            }
            $this->process($contentElementUid, ['pi_flexform' => ['data' => $sheets]]);
        }

        $this->removePowermailSheets($contentElementUid);
    }

    /**
     * Same algorithm as EXT:form (DataStructureIdentifierListener / FormFrontendController).
     */
    public function buildSheetIdentifier(string $persistenceIdentifier, string $prototypeName, string $formIdentifier, string $finisherIdentifier): string
    {
        return md5($persistenceIdentifier . $prototypeName . $formIdentifier . $finisherIdentifier);
    }

    /**
     * @param array{section: bool, value: mixed, itemKey?: string, itemValue?: string, container?: string} $spec
     * @return array<int, array<string, array{el: array<string, array{vDEF: string}>}>>
     */
    private function buildSectionItems(array $spec): array
    {
        $items = [];
        $index = 1;
        foreach ((array)$spec['value'] as $key => $value) {
            $items[$index++] = [
                $spec['container'] ?? '_arrayContainer' => [
                    'el' => [
                        $spec['itemKey'] ?? 'email' => ['vDEF' => (string)$key],
                        $spec['itemValue'] ?? 'name' => ['vDEF' => (string)$value],
                    ],
                ],
            ];
        }
        return $items;
    }

    /**
     * @param array<string, mixed> $fields
     */
    private function process(int $contentElementUid, array $fields): void
    {
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start(['tt_content' => [$contentElementUid => $fields]], []);
        $dataHandler->process_datamap();
        if ($dataHandler->errorLog !== []) {
            throw new \RuntimeException(
                sprintf('Updating tt_content:%d failed: %s', $contentElementUid, implode('; ', $dataHandler->errorLog)),
                1764000001
            );
        }
    }

    /**
     * DataHandler keeps sheets of the previous data structure. The powermail sheets are
     * meaningless for the EXT:form plugin and are removed to keep the record clean.
     */
    private function removePowermailSheets(int $contentElementUid): void
    {
        $connection = $this->connectionPool->getConnectionForTable('tt_content');
        $flexForm = (string)$connection->select(['pi_flexform'], 'tt_content', ['uid' => $contentElementUid])->fetchOne();
        if ($flexForm === '') {
            return;
        }
        $flexArray = GeneralUtility::xml2array($flexForm);
        if (!is_array($flexArray) || !isset($flexArray['data'])) {
            return;
        }
        $removed = false;
        foreach (self::POWERMAIL_SHEETS as $sheet) {
            if (isset($flexArray['data'][$sheet])) {
                unset($flexArray['data'][$sheet]);
                $removed = true;
            }
        }
        if (!$removed) {
            return;
        }
        $connection->update(
            'tt_content',
            ['pi_flexform' => $this->flexFormTools->flexArray2Xml($flexArray)],
            ['uid' => $contentElementUid]
        );
    }
}
