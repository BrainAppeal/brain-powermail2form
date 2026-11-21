<?php

declare(strict_types=1);

namespace BrainAppeal\Powermail2form\Converter\Field;

use BrainAppeal\Powermail2form\Converter\ConversionContext;
use BrainAppeal\Powermail2form\Domain\Dto\PowermailField;

/**
 * powermail "text" (RTE) and "html" fields become StaticText elements.
 */
final class StaticTextFieldConverter extends AbstractFieldConverter
{
    protected function getSupportedTypes(): array
    {
        return ['text', 'html'];
    }

    public function convert(PowermailField $field, ConversionContext $context): array
    {
        $element = $this->createElement($field, $context, 'StaticText');
        $element['properties']['text'] = trim($field->text);
        if (str_contains($field->css, 'nolabel')) {
            $element['label'] = '';
        }
        return $this->applyCss($field, $element);
    }
}
