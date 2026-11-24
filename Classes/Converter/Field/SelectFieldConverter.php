<?php

declare(strict_types=1);

namespace BrainAppeal\Powermail2form\Converter\Field;

use BrainAppeal\Powermail2form\Converter\ConversionContext;
use BrainAppeal\Powermail2form\Domain\Dto\PowermailField;

final class SelectFieldConverter extends AbstractFieldConverter
{
    protected function getSupportedTypes(): array
    {
        return ['select'];
    }

    public function convert(PowermailField $field, ConversionContext $context): array
    {
        $element = $this->createElement($field, $context, $field->multiselect ? 'MultiSelect' : 'SingleSelect');
        $element = $this->applyOptions($field, $element, $context, $field->multiselect, !$field->multiselect);
        $element = $this->applyDescription($field, $element);
        $element = $this->applyMandatory($field, $element);
        $element = $this->applyValidation($field, $element, $context);
        $element = $this->applyAutocomplete($field, $element);
        return $this->applyCss($field, $element);
    }
}
