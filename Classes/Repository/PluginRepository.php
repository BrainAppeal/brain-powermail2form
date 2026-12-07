<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Repository;

use BrainAppeal\Powermail2form\Domain\Dto\PluginConfiguration;
use TYPO3\CMS\Core\Configuration\FlexForm\FlexFormTools;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Reads powermail plugins (tt_content, CType=powermail_pi1) including their FlexForm settings.
 */
final readonly class PluginRepository
{
    public const CTYPE_POWERMAIL = 'powermail_pi1';

    public function __construct(
        private ConnectionPool $connectionPool,
        private FlexFormTools $flexFormTools,
    ) {}

    /**
     * Returns all default language plugins. Localized plugin records are attached
     * to their parent via PluginConfiguration::$translations.
     *
     * @return list<PluginConfiguration>
     */
    public function findAll(): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $queryBuilder->getRestrictions()->removeAll();
        $rows = $queryBuilder
            ->select('uid', 'pid', 'header', 'sys_language_uid', 'l18n_parent', 'pi_flexform')
            ->from('tt_content')
            ->where(
                $queryBuilder->expr()->eq('deleted', 0),
                $queryBuilder->expr()->eq('CType', $queryBuilder->createNamedParameter(self::CTYPE_POWERMAIL))
            )
            ->orderBy('sys_language_uid')
            ->addOrderBy('uid')
            ->executeQuery()
            ->fetchAllAssociative();

        /** @var array<int, PluginConfiguration> $defaults */
        $defaults = [];
        /** @var array<int, list<PluginConfiguration>> $translationsByParent */
        $translationsByParent = [];
        /** @var list<PluginConfiguration> $orphanTranslations */
        $orphanTranslations = [];

        foreach ($rows as $row) {
            $plugin = PluginConfiguration::fromRow($row, $this->parseFlexForm((string)($row['pi_flexform'] ?? '')));
            if ($plugin->sysLanguageUid > 0 && $plugin->l18nParent > 0) {
                $translationsByParent[$plugin->l18nParent][] = $plugin;
            } elseif ($plugin->sysLanguageUid > 0) {
                $orphanTranslations[] = $plugin;
            } else {
                $defaults[$plugin->uid] = $plugin;
            }
        }

        $result = [];
        foreach ($defaults as $uid => $plugin) {
            $result[] = $plugin->withTranslations($translationsByParent[$uid] ?? []);
            unset($translationsByParent[$uid]);
        }
        // Translations whose parent is not a powermail plugin anymore are treated as standalone plugins
        foreach ($translationsByParent as $translations) {
            foreach ($translations as $translation) {
                $result[] = $translation;
            }
        }
        foreach ($orphanTranslations as $translation) {
            $result[] = $translation;
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    private function parseFlexForm(string $flexForm): array
    {
        if (trim($flexForm) === '') {
            return [];
        }
        return $this->flexFormTools->convertFlexFormContentToArray($flexForm);
    }
}
