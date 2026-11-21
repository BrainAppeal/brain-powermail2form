<?php

declare(strict_types=1);

namespace BrainAppeal\Powermail2form\Converter\Field;

use BrainAppeal\Powermail2form\Converter\ConversionContext;
use BrainAppeal\Powermail2form\Domain\Dto\PowermailField;

final class PasswordFieldConverter extends AbstractFieldConverter
{
    protected function getSupportedTypes(): array
    {
        return ['password'];
    }

    public function convert(PowermailField $field, ConversionContext $context): array
    {
        $element = $this->createElement($field, $context, 'Password');
        $element = $this->applyPlaceholder($field, $element);
        $element = $this->applyDescription($field, $element);
        $element = $this->applyMandatory($field, $element);
        $element = $this->applyValidation($field, $element, $context);
        return $this->applyCss($field, $element);
    }
}
