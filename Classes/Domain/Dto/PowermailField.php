<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Domain\Dto;

/**
 * Raw representation of a tx_powermail_domain_model_field record (default language).
 */
final readonly class PowermailField
{
    /**
     * @param array<int, array<string, mixed>> $translations Raw localized rows keyed by sys_language_uid
     */
    public function __construct(
        public int $uid,
        public string $title,
        public string $type,
        public string $marker,
        public string $settings,
        public string $text,
        public string $prefillValue,
        public string $placeholder,
        public string $description,
        public string $css,
        public bool $mandatory,
        public string $mandatoryText,
        public int $validation,
        public string $validationConfiguration,
        public bool $multiselect,
        public string $datepickerSettings,
        public string $feuserValue,
        public bool $senderEmail,
        public bool $senderName,
        public int $contentElement,
        public bool $hidden,
        public string $createFromTyposcript,
        public int $sorting,
        public string $autocompleteToken = '',
        public string $autocompleteSection = '',
        public string $autocompleteType = '',
        public string $autocompletePurpose = '',
        public array $translations = [],
    ) {}

    /**
     * @param array<string, mixed> $row
     * @param array<int, array<string, mixed>> $translations
     */
    public static function fromRow(array $row, array $translations = []): self
    {
        return new self(
            uid: (int)$row['uid'],
            title: trim((string)($row['title'] ?? '')),
            type: (string)($row['type'] ?? ''),
            marker: (string)($row['marker'] ?? ''),
            settings: (string)($row['settings'] ?? ''),
            text: (string)($row['text'] ?? ''),
            prefillValue: (string)($row['prefill_value'] ?? ''),
            placeholder: (string)($row['placeholder'] ?? ''),
            description: (string)($row['description'] ?? ''),
            css: trim((string)($row['css'] ?? '')),
            mandatory: (bool)($row['mandatory'] ?? false),
            mandatoryText: (string)($row['mandatory_text'] ?? ''),
            validation: (int)($row['validation'] ?? 0),
            validationConfiguration: trim((string)($row['validation_configuration'] ?? '')),
            multiselect: (bool)($row['multiselect'] ?? false),
            datepickerSettings: (string)($row['datepicker_settings'] ?? ''),
            feuserValue: (string)($row['feuser_value'] ?? ''),
            senderEmail: (bool)($row['sender_email'] ?? false),
            senderName: (bool)($row['sender_name'] ?? false),
            contentElement: (int)($row['content_element'] ?? 0),
            hidden: (bool)($row['hidden'] ?? false),
            createFromTyposcript: trim((string)($row['create_from_typoscript'] ?? '')),
            sorting: (int)($row['sorting'] ?? 0),
            autocompleteToken: trim((string)($row['autocomplete_token'] ?? '')),
            autocompleteSection: trim((string)($row['autocomplete_section'] ?? '')),
            autocompleteType: trim((string)($row['autocomplete_type'] ?? '')),
            autocompletePurpose: trim((string)($row['autocomplete_purpose'] ?? '')),
            translations: $translations,
        );
    }

    public function describe(): string
    {
        return sprintf('field #%d "%s" (%s)', $this->uid, $this->title, $this->type);
    }
}
