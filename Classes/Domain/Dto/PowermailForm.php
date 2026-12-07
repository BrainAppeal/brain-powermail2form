<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Domain\Dto;

final readonly class PowermailForm
{
    /**
     * @param list<PowermailPage> $pages
     * @param array<int, array<string, mixed>> $translations
     */
    public function __construct(
        public int $uid,
        public int $pid,
        public string $title,
        public string $css,
        public bool $hidden,
        public array $pages,
        public array $translations = [],
        public string $autocompleteToken = '',
    ) {}

    /**
     * @param array<string, mixed> $row
     * @param list<PowermailPage> $pages
     * @param array<int, array<string, mixed>> $translations
     */
    public static function fromRow(array $row, array $pages, array $translations = []): self
    {
        return new self(
            uid: (int)$row['uid'],
            pid: (int)($row['pid'] ?? 0),
            title: trim((string)($row['title'] ?? '')),
            css: trim((string)($row['css'] ?? '')),
            hidden: (bool)($row['hidden'] ?? false),
            pages: $pages,
            translations: $translations,
            autocompleteToken: trim((string)($row['autocomplete_token'] ?? '')),
        );
    }

    /**
     * @return iterable<PowermailField>
     */
    public function getAllFields(): iterable
    {
        foreach ($this->pages as $page) {
            yield from $page->fields;
        }
    }

    public function hasTranslations(): bool
    {
        if ($this->translations !== []) {
            return true;
        }
        foreach ($this->pages as $page) {
            if ($page->translations !== []) {
                return true;
            }
            foreach ($page->fields as $field) {
                if ($field->translations !== []) {
                    return true;
                }
            }
        }
        return false;
    }

    public function describe(): string
    {
        return sprintf('form #%d "%s"', $this->uid, $this->title);
    }
}
