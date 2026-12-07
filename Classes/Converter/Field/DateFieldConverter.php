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
 * powermail date fields: "date" => native Date element, "datetime" => DatePicker with time selector,
 * "time" => Text element (EXT:form has no time element).
 */
final class DateFieldConverter extends AbstractFieldConverter
{
    protected function getSupportedTypes(): array
    {
        return ['date'];
    }

    public function convert(PowermailField $field, ConversionContext $context): array
    {
        switch ($field->datepickerSettings) {
            case 'datetime':
                $element = $this->createElement($field, $context, 'DatePicker');
                $element['properties']['dateFormat'] = 'Y-m-d H:i';
                $element['properties']['enableDatePicker'] = true;
                $element['properties']['displayTimeSelector'] = true;
                break;
            case 'time':
                $element = $this->createElement($field, $context, 'Text');
                $element['properties']['fluidAdditionalAttributes']['placeholder'] = 'HH:MM';
                $context->addWarning('time fields are not supported by EXT:form; a Text element was created.', $field);
                break;
            default:
                $element = $this->createElement($field, $context, 'Date');
        }
        $element = $this->applyDefaultValue($field, $element);
        $element = $this->applyDescription($field, $element);
        $element = $this->applyMandatory($field, $element);
        return $this->applyCss($field, $element);
    }
}
