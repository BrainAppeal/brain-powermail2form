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
 * Maps the powermail "validation" select (1-10) to EXT:form element types and validators.
 */
final class ValidationConverter
{
    public const VALIDATION_NONE = 0;
    public const VALIDATION_EMAIL = 1;
    public const VALIDATION_URL = 2;
    public const VALIDATION_PHONE = 3;
    public const VALIDATION_NUMBERS_ONLY = 4;
    public const VALIDATION_LETTERS_ONLY = 5;
    public const VALIDATION_MIN_NUMBER = 6;
    public const VALIDATION_MAX_NUMBER = 7;
    public const VALIDATION_RANGE = 8;
    public const VALIDATION_LENGTH = 9;
    public const VALIDATION_PATTERN = 10;

    private const PATTERN_URL = '/^https?:\/\/[^\s]+$/';
    private const PATTERN_PHONE = '/^\+?[0-9 ()\/\-.]{3,}$/';
    private const PATTERN_LETTERS = '/^[\p{L}\s\-]*$/u';

    /** NotEmpty validator error codes (TYPO3\CMS\Extbase\Validation\Validator\NotEmptyValidator) */
    public const NOT_EMPTY_ERROR_CODES = [1221560910, 1221560718, 1347992400];

    /**
     * Adds NotEmpty validator (+ custom error message) when the powermail field is mandatory.
     *
     * @param array<string, mixed> $element
     * @return array<string, mixed>
     */
    public function applyMandatory(PowermailField $field, array $element): array
    {
        if (!$field->mandatory) {
            return $element;
        }
        $element['properties']['fluidAdditionalAttributes']['required'] = 'required';
        $element['validators'][] = ['identifier' => 'NotEmpty'];
        if (trim($field->mandatoryText) !== '') {
            foreach (self::NOT_EMPTY_ERROR_CODES as $code) {
                $element['properties']['validationErrorMessages'][] = [
                    'code' => $code,
                    'message' => trim($field->mandatoryText),
                ];
            }
        }
        return $element;
    }

    /**
     * Applies the powermail validation. For plain text elements the element type may change
     * (e.g. to Email, Url, Telephone or Number), otherwise validators are added.
     *
     * @param array<string, mixed> $element
     * @return array<string, mixed>
     */
    public function applyValidation(PowermailField $field, array $element, ConversionContext $context): array
    {
        $allowTypeChange = ($element['type'] ?? '') === 'Text';
        $configuration = $field->validationConfiguration;

        switch ($field->validation) {
            case self::VALIDATION_NONE:
                break;
            case self::VALIDATION_EMAIL:
                if ($allowTypeChange) {
                    $element['type'] = 'Email';
                }
                $element['validators'][] = ['identifier' => 'EmailAddress'];
                break;
            case self::VALIDATION_URL:
                if ($allowTypeChange) {
                    $element['type'] = 'Url';
                }
                $element['validators'][] = $this->regularExpression(self::PATTERN_URL);
                break;
            case self::VALIDATION_PHONE:
                if ($allowTypeChange) {
                    $element['type'] = 'Telephone';
                }
                $element['validators'][] = $this->regularExpression(self::PATTERN_PHONE);
                break;
            case self::VALIDATION_NUMBERS_ONLY:
                if ($allowTypeChange) {
                    $element['type'] = 'Number';
                }
                $element['validators'][] = ['identifier' => 'Number'];
                break;
            case self::VALIDATION_LETTERS_ONLY:
                $element['validators'][] = $this->regularExpression(self::PATTERN_LETTERS);
                break;
            case self::VALIDATION_MIN_NUMBER:
                if ($configuration === '' || !is_numeric($configuration)) {
                    $context->addWarning('validation "Min Number" without numeric configuration skipped.', $field);
                    break;
                }
                $element['validators'][] = ['identifier' => 'NumberRange', 'options' => ['minimum' => $configuration + 0]];
                break;
            case self::VALIDATION_MAX_NUMBER:
                if ($configuration === '' || !is_numeric($configuration)) {
                    $context->addWarning('validation "Max Number" without numeric configuration skipped.', $field);
                    break;
                }
                $element['validators'][] = ['identifier' => 'NumberRange', 'options' => ['maximum' => $configuration + 0]];
                break;
            case self::VALIDATION_RANGE:
                $range = $this->parseRange($configuration);
                if ($range === null) {
                    $context->addWarning(sprintf('validation "Range" with invalid configuration "%s" skipped.', $configuration), $field);
                    break;
                }
                $element['validators'][] = ['identifier' => 'NumberRange', 'options' => ['minimum' => $range[0], 'maximum' => $range[1]]];
                break;
            case self::VALIDATION_LENGTH:
                $range = $this->parseLength($configuration);
                if ($range === null) {
                    $context->addWarning(sprintf('validation "Length" with invalid configuration "%s" skipped.', $configuration), $field);
                    break;
                }
                $element['validators'][] = ['identifier' => 'StringLength', 'options' => ['minimum' => $range[0], 'maximum' => $range[1]]];
                break;
            case self::VALIDATION_PATTERN:
                if ($configuration === '') {
                    $context->addWarning('validation "Pattern" without pattern skipped.', $field);
                    break;
                }
                $element['validators'][] = $this->regularExpression($this->normalizePattern($configuration));
                break;
            default:
                $context->addWarning(sprintf('unknown validation type %d skipped.', $field->validation), $field);
        }

        return $element;
    }

    /**
     * @return array{identifier: string, options: array{regularExpression: string}}
     */
    private function regularExpression(string $pattern): array
    {
        return ['identifier' => 'RegularExpression', 'options' => ['regularExpression' => $pattern]];
    }

    /**
     * @return array{0: int|float, 1: int|float}|null
     */
    private function parseRange(string $configuration): ?array
    {
        $parts = array_map('trim', explode(',', $configuration));
        if (count($parts) !== 2 || !is_numeric($parts[0]) || !is_numeric($parts[1])) {
            return null;
        }
        return [$parts[0] + 0, $parts[1] + 0];
    }

    /**
     * powermail accepts "min,max" as well as a single maximum length (minimum 1); editors often add text like "2000 Zeichen".
     *
     * @return array{0: int, 1: int}|null
     */
    private function parseLength(string $configuration): ?array
    {
        $parts = array_map('trim', explode(',', $configuration));
        $numbers = [];
        foreach ($parts as $part) {
            if (preg_match('/\\d+/', $part, $matches)) {
                $numbers[] = (int)$matches[0];
            }
        }
        if ($numbers === [] || count($numbers) > 2) {
            return null;
        }
        // single value: powermail treats it as maximum with a minimum of 1
        return count($numbers) === 1 ? [1, $numbers[0]] : [$numbers[0], $numbers[1]];
    }

    /**
     * powermail wraps the pattern with "~" delimiters at runtime; do the same when no delimiter is present.
     */
    private function normalizePattern(string $pattern): string
    {
        if (preg_match('/^([\/~#%|]).*\1[a-zA-Z]*$/s', $pattern)) {
            return $pattern;
        }
        return '~' . $pattern . '~';
    }
}
