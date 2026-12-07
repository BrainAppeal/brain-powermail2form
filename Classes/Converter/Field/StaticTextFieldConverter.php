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
        // powermail never renders the title of text and html fields, EXT:form renders the label as heading
        $element['label'] = '';
        return $this->applyCss($field, $element);
    }
}
