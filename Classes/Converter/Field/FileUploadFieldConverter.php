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

final class FileUploadFieldConverter extends AbstractFieldConverter
{
    protected function getSupportedTypes(): array
    {
        return ['file'];
    }

    public function convert(PowermailField $field, ConversionContext $context): array
    {
        $element = $this->createElement($field, $context, 'FileUpload');
        $element['properties']['saveToFileMount'] = $context->options->uploadFolder;
        $element['properties']['allowedMimeTypes'] = $context->options->allowedMimeTypes;
        if ($field->multiselect) {
            $element['properties']['multiple'] = true;
        }
        $element = $this->applyDescription($field, $element);
        $element = $this->applyMandatory($field, $element);
        return $this->applyCss($field, $element);
    }
}
