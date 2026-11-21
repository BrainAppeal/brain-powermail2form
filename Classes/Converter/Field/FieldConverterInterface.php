<?php

declare(strict_types=1);

namespace BrainAppeal\Powermail2form\Converter\Field;

use BrainAppeal\Powermail2form\Converter\ConversionContext;
use BrainAppeal\Powermail2form\Domain\Dto\PowermailField;

/**
 * Converts one powermail field into an EXT:form element array.
 * Implementations are auto-registered via the tag "brain_powermail2form.field_converter".
 */
interface FieldConverterInterface
{
    public function supports(PowermailField $field): bool;

    /**
     * @return array<string, mixed>|null null = field produces no element (e.g. submit button)
     */
    public function convert(PowermailField $field, ConversionContext $context): ?array;
}
