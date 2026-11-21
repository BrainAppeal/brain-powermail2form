<?php

declare(strict_types=1);

namespace BrainAppeal\Powermail2form\Converter\Field;

use BrainAppeal\Powermail2form\Converter\ConversionContext;
use BrainAppeal\Powermail2form\Domain\Dto\PowermailField;

final class RadioFieldConverter extends AbstractFieldConverter
{
    protected function getSupportedTypes(): array
    {
        return ['radio'];
    }

    public function convert(PowermailField $field, ConversionContext $context): array
    {
        $element = $this->createElement($field, $context, 'RadioButton');
        $element = $this->applyOptions($field, $element, $context, false, false);
        $element = $this->applyDescription($field, $element);
        $element = $this->applyMandatory($field, $element);
        $element = $this->applyValidation($field, $element, $context);
        return $this->applyCss($field, $element, 'fieldsetClassAttribute');
    }
}
