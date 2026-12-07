<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Converter;

use BrainAppeal\Powermail2form\Domain\Dto\PowermailField;

/**
 * Builds the HTML "autocomplete" attribute from the powermail field columns autocomplete_token,
 * autocomplete_section, autocomplete_type and autocomplete_purpose, applying the same rules as
 * powermail's AutocompleteViewHelper (WHATWG autofill spec).
 */
final class AutocompleteConverter
{
    private const STANDALONE_TOKENS = ['on', 'off'];
    private const TYPES = ['shipping', 'billing'];
    private const PURPOSES = ['home', 'work', 'mobile', 'fax', 'pager'];
    private const TOKENS_WITH_PURPOSE = ['tel', 'email', 'impp'];
    private const FIELD_TYPES_WITH_PURPOSE = ['input', 'textarea', 'hidden'];
    private const TOKENS_WITHOUT_SECTION = [
        'nickname', 'sex', 'impp', 'url', 'organization-title',
        'username', 'new-password', 'current-password', 'one-time-code',
        'bday', 'bday-day', 'bday-month', 'bday-year', 'language', 'photo',
    ];
    private const TOKENS_WITHOUT_TYPE = [
        'nickname', 'sex', 'impp', 'url', 'organization-title',
        'tel-country-code', 'tel-area-code', 'tel-national', 'tel-local',
        'tel-local-prefix', 'tel-local-suffix', 'tel-extension',
        'username', 'new-password', 'current-password', 'one-time-code',
        'bday', 'bday-day', 'bday-month', 'bday-year', 'language', 'photo',
    ];
    private const TOKENS_BY_FIELD_TYPE = [
        'select' => ['country', 'country-name', 'language', 'sex', 'bday', 'bday-day', 'bday-month', 'bday-year', 'title', 'address-level1', 'address-level2', 'cc-exp-month', 'cc-exp-year'],
        'country' => ['country', 'country-name'],
        'hidden' => ['name', 'honorific-prefix', 'given-name', 'additional-name', 'family-name', 'honorific-suffix', 'email', 'username', 'organization', 'organization-title', 'country', 'country-name', 'language'],
        'password' => ['new-password', 'current-password'],
    ];

    /**
     * Returns the attribute value or an empty string when the field has no (valid) token.
     */
    public function convert(PowermailField $field): string
    {
        $token = trim($field->autocompleteToken);
        if ($token === '') {
            return '';
        }
        if (in_array($token, self::STANDALONE_TOKENS, true)) {
            return $token;
        }
        if (!$this->tokenIsAllowedForFieldType($token, $field->type)) {
            return '';
        }
        $parts = [];
        $section = trim($field->autocompleteSection);
        if ($section !== '' && !in_array($token, self::TOKENS_WITHOUT_SECTION, true)) {
            $parts[] = 'section-' . $section;
        }
        if (in_array($field->autocompleteType, self::TYPES, true) && !in_array($token, self::TOKENS_WITHOUT_TYPE, true)) {
            $parts[] = $field->autocompleteType;
        }
        if (
            in_array($field->autocompletePurpose, self::PURPOSES, true)
            && in_array($token, self::TOKENS_WITH_PURPOSE, true)
            && in_array($field->type, self::FIELD_TYPES_WITH_PURPOSE, true)
        ) {
            $parts[] = $field->autocompletePurpose;
        }
        $parts[] = $token;
        return implode(' ', $parts);
    }

    private function tokenIsAllowedForFieldType(string $token, string $fieldType): bool
    {
        if (in_array($fieldType, ['input', 'textarea'], true)) {
            return true;
        }
        return in_array($token, self::TOKENS_BY_FIELD_TYPE[$fieldType] ?? [], true);
    }
}
