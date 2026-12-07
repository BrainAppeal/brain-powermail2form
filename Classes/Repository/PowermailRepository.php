<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Repository;

use BrainAppeal\Powermail2form\Domain\Dto\PowermailField;
use BrainAppeal\Powermail2form\Domain\Dto\PowermailForm;
use BrainAppeal\Powermail2form\Domain\Dto\PowermailPage;
use Doctrine\DBAL\ParameterType;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;

/**
 * Reads powermail forms, pages and fields directly from the database.
 *
 * Deliberately independent of EXT:powermail PHP classes so that the migration
 * can run even when powermail itself is not installed or not compatible with
 * the current TYPO3 core version.
 */
final readonly class PowermailRepository
{
    public const TABLE_FORM = 'tx_powermail_domain_model_form';
    public const TABLE_PAGE = 'tx_powermail_domain_model_page';
    public const TABLE_FIELD = 'tx_powermail_domain_model_field';

    public function __construct(
        private ConnectionPool $connectionPool,
    ) {}

    public function tablesExist(): bool
    {
        $schemaManager = $this->connectionPool->getConnectionForTable(self::TABLE_FORM)->createSchemaManager();
        return $schemaManager->tablesExist([self::TABLE_FORM, self::TABLE_PAGE, self::TABLE_FIELD]);
    }

    /**
     * @param list<int> $uids Empty list = all forms
     * @return list<PowermailForm>
     */
    public function findForms(array $uids = []): array
    {
        $queryBuilder = $this->createQueryBuilder(self::TABLE_FORM);
        $queryBuilder
            ->select('*')
            ->from(self::TABLE_FORM)
            ->where(
                $queryBuilder->expr()->eq('deleted', 0),
                $queryBuilder->expr()->eq('sys_language_uid', 0)
            )
            ->orderBy('uid');
        if ($uids !== []) {
            $queryBuilder->andWhere(
                $queryBuilder->expr()->in('uid', $queryBuilder->createNamedParameter($uids, Connection::PARAM_INT_ARRAY))
            );
        }

        $forms = [];
        foreach ($queryBuilder->executeQuery()->fetchAllAssociative() as $row) {
            $forms[] = PowermailForm::fromRow(
                $row,
                $this->findPages((int)$row['uid']),
                $this->findTranslations(self::TABLE_FORM, (int)$row['uid'])
            );
        }
        return $forms;
    }

    /**
     * @return list<int> uids of all (non deleted, default language) powermail forms
     */
    public function findAllFormUids(): array
    {
        $queryBuilder = $this->createQueryBuilder(self::TABLE_FORM);
        $uids = $queryBuilder
            ->select('uid')
            ->from(self::TABLE_FORM)
            ->where(
                $queryBuilder->expr()->eq('deleted', 0),
                $queryBuilder->expr()->eq('sys_language_uid', 0)
            )
            ->executeQuery()
            ->fetchFirstColumn();
        return array_map('intval', $uids);
    }

    /**
     * @return list<PowermailPage>
     */
    private function findPages(int $formUid): array
    {
        $queryBuilder = $this->createQueryBuilder(self::TABLE_PAGE);
        $rows = $queryBuilder
            ->select('*')
            ->from(self::TABLE_PAGE)
            ->where(
                $queryBuilder->expr()->eq('deleted', 0),
                $queryBuilder->expr()->eq('sys_language_uid', 0),
                $queryBuilder->expr()->eq('form', $queryBuilder->createNamedParameter($formUid, ParameterType::INTEGER))
            )
            ->orderBy('sorting')
            ->addOrderBy('uid')
            ->executeQuery()
            ->fetchAllAssociative();

        $pages = [];
        foreach ($rows as $row) {
            $pages[] = PowermailPage::fromRow(
                $row,
                $this->findFields((int)$row['uid']),
                $this->findTranslations(self::TABLE_PAGE, (int)$row['uid'])
            );
        }
        return $pages;
    }

    /**
     * @return list<PowermailField>
     */
    private function findFields(int $pageUid): array
    {
        $queryBuilder = $this->createQueryBuilder(self::TABLE_FIELD);
        $rows = $queryBuilder
            ->select('*')
            ->from(self::TABLE_FIELD)
            ->where(
                $queryBuilder->expr()->eq('deleted', 0),
                $queryBuilder->expr()->eq('sys_language_uid', 0),
                $queryBuilder->expr()->eq('page', $queryBuilder->createNamedParameter($pageUid, ParameterType::INTEGER))
            )
            ->orderBy('sorting')
            ->addOrderBy('uid')
            ->executeQuery()
            ->fetchAllAssociative();

        $fields = [];
        foreach ($rows as $row) {
            $fields[] = PowermailField::fromRow($row, $this->findTranslations(self::TABLE_FIELD, (int)$row['uid']));
        }
        return $fields;
    }

    /**
     * @return array<int, array<string, mixed>> Localized rows keyed by sys_language_uid
     */
    private function findTranslations(string $table, int $parentUid): array
    {
        $queryBuilder = $this->createQueryBuilder($table);
        $rows = $queryBuilder
            ->select('*')
            ->from($table)
            ->where(
                $queryBuilder->expr()->eq('deleted', 0),
                $queryBuilder->expr()->gt('sys_language_uid', 0),
                $queryBuilder->expr()->eq('l10n_parent', $queryBuilder->createNamedParameter($parentUid, ParameterType::INTEGER))
            )
            ->orderBy('sys_language_uid')
            ->executeQuery()
            ->fetchAllAssociative();

        $translations = [];
        foreach ($rows as $row) {
            $translations[(int)$row['sys_language_uid']] = $row;
        }
        return $translations;
    }

    private function createQueryBuilder(string $table): QueryBuilder
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll();
        return $queryBuilder;
    }
}
