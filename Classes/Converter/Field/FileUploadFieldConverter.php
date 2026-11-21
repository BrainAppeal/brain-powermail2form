<?php

declare(strict_types=1);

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
