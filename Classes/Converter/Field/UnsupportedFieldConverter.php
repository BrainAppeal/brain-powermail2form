<?php

declare(strict_types=1);

namespace BrainAppeal\Powermail2form\Converter\Field;

use BrainAppeal\Powermail2form\Converter\ConversionContext;
use BrainAppeal\Powermail2form\Domain\Dto\PowermailField;

/**
 * powermail field types without an EXT:form counterpart. They are skipped with an explanatory warning.
 */
final class UnsupportedFieldConverter extends AbstractFieldConverter
{
    private const REASONS = [
        'captcha' => 'EXT:form ships a Honeypot by default; use a captcha extension for EXT:form if required.',
        'reset' => 'EXT:form has no reset button.',
        'location' => 'geolocation fields are not available in EXT:form.',
        'typoscript' => 'TypoScript generated fields are not available in EXT:form.',
    ];

    protected function getSupportedTypes(): array
    {
        return array_keys(self::REASONS);
    }

    public function convert(PowermailField $field, ConversionContext $context): ?array
    {
        $context->addWarning(sprintf('field type "%s" was skipped: %s', $field->type, self::REASONS[$field->type]), $field);
        return null;
    }
}
