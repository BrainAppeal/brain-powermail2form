<?php

declare(strict_types=1);

namespace BrainAppeal\Powermail2form\Converter\Field;

use BrainAppeal\Powermail2form\Converter\ConversionContext;
use BrainAppeal\Powermail2form\Domain\Dto\PowermailField;

/**
 * powermail "check" fields with exactly one option become a Checkbox,
 * fields with several options become a MultiCheckbox.
 */
final class CheckFieldConverter extends AbstractFieldConverter
{
    protected function getSupportedTypes(): array
    {
        return ['check'];
    }

    public function convert(PowermailField $field, ConversionContext $context): array
    {
        $options = $this->optionsParser->parse($field->settings);

        if (count($options) <= 1) {
            $element = $this->createElement($field, $context, 'Checkbox');
            $option = $options[0] ?? ['label' => $field->title, 'value' => '1', 'selected' => false, 'explicitValue' => false];
            // EXT:form checkboxes have a single label: the option text is what the user sees next to the box
            $element['label'] = $option['label'] !== '' ? $option['label'] : $field->title;
            $element['properties']['value'] = $option['explicitValue'] && $option['value'] !== '' ? $option['value'] : '1';
            if ($option['selected']) {
                $element['defaultValue'] = $element['properties']['value'];
            }
            if ($field->title !== '' && $option['label'] !== '' && $option['label'] !== $field->title && !str_contains($field->css, 'nolabel')) {
                $context->addWarning(sprintf('the field title "%s" was dropped; the option label "%s" is used as checkbox label.', $field->title, strip_tags($option['label'])), $field);
            }
            $element = $this->applyDescription($field, $element);
            $element = $this->applyMandatory($field, $element);
            return $this->applyCss($field, $element);
        }

        $element = $this->createElement($field, $context, 'MultiCheckbox');
        $element = $this->applyOptions($field, $element, $context, true, false);
        $element = $this->applyDescription($field, $element);
        $element = $this->applyMandatory($field, $element);
        $element = $this->applyValidation($field, $element, $context);
        return $this->applyCss($field, $element, 'fieldsetClassAttribute');
    }
}
