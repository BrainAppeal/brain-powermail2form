<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Domain\Dto;

final readonly class PowermailPage
{
    /**
     * @param list<PowermailField> $fields
     * @param array<int, array<string, mixed>> $translations
     */
    public function __construct(
        public int $uid,
        public string $title,
        public string $css,
        public bool $hidden,
        public int $sorting,
        public array $fields,
        public array $translations = [],
    ) {}

    /**
     * @param array<string, mixed> $row
     * @param list<PowermailField> $fields
     * @param array<int, array<string, mixed>> $translations
     */
    public static function fromRow(array $row, array $fields, array $translations = []): self
    {
        return new self(
            uid: (int)$row['uid'],
            title: trim((string)($row['title'] ?? '')),
            css: trim((string)($row['css'] ?? '')),
            hidden: (bool)($row['hidden'] ?? false),
            sorting: (int)($row['sorting'] ?? 0),
            fields: $fields,
            translations: $translations,
        );
    }
}
