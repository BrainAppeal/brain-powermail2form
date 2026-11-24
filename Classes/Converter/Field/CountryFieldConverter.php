<?php

declare(strict_types=1);

namespace BrainAppeal\Powermail2form\Converter\Field;

use BrainAppeal\Powermail2form\Converter\ConversionContext;
use BrainAppeal\Powermail2form\Domain\Dto\PowermailField;

final class CountryFieldConverter extends AbstractFieldConverter
{
    protected function getSupportedTypes(): array
    {
        return ['country'];
    }

    public function convert(PowermailField $field, ConversionContext $context): array
    {
        $element = $this->createElement($field, $context, 'CountrySelect');
        $element = $this->applyDescription($field, $element);
        $element = $this->applyMandatory($field, $element);
        $element = $this->applyAutocomplete($field, $element);
        return $this->applyCss($field, $element);
    }
}
