<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Converter\Field;

use BrainAppeal\Powermail2form\Converter\ConversionContext;
use BrainAppeal\Powermail2form\Domain\Dto\PowermailField;

/**
 * powermail "check" fields with exactly one option become a Checkbox (the option text is the label,
 * which may contain HTML like privacy links). A field title shown above the box is kept as
 * "properties.groupLabel" (rendered by the sitepackage Checkbox partial, translatable via
 * brain_form_plus). Fields with several options become a MultiCheckbox; EXT:form strips HTML
 * from option labels there.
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
            $element['label'] = $option['label'] !== '' ? $option['label'] : $field->title;
            $element['properties']['value'] = $option['explicitValue'] && $option['value'] !== '' ? $option['value'] : '1';
            if ($option['selected']) {
                $element['defaultValue'] = $element['properties']['value'];
            }
            if (self::hasDistinctTitle($field, $option['label'])) {
                $element['properties']['groupLabel'] = trim($field->title);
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
        return $this->applyCss($field, $element);
    }

    /**
     * True when powermail shows the field title above the checkbox in addition to the option text
     * (not hidden via "nolabel" and not identical to the option text).
     */
    public static function hasDistinctTitle(PowermailField $field, string $optionLabel): bool
    {
        return trim($field->title) !== ''
            && trim($optionLabel) !== ''
            && trim(strip_tags($optionLabel)) !== trim($field->title)
            && !str_contains($field->css, 'nolabel');
    }
}
