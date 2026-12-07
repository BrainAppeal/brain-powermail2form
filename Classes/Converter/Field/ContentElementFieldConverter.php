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

final class ContentElementFieldConverter extends AbstractFieldConverter
{
    protected function getSupportedTypes(): array
    {
        return ['content'];
    }

    public function convert(PowermailField $field, ConversionContext $context): ?array
    {
        if ($field->contentElement <= 0) {
            $context->addWarning('content field without content element was skipped.', $field);
            return null;
        }
        $element = $this->createElement($field, $context, 'ContentElement');
        unset($element['label']);
        $element['properties']['contentElementUid'] = (string)$field->contentElement;
        return $element;
    }
}
