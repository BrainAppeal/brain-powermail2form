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
 * The submit button is not an element in EXT:form; its title becomes the form's submitButtonLabel.
 */
final class SubmitFieldConverter extends AbstractFieldConverter
{
    protected function getSupportedTypes(): array
    {
        return ['submit'];
    }

    public function convert(PowermailField $field, ConversionContext $context): ?array
    {
        if ($context->submitButtonLabel === null && $field->title !== '') {
            $context->submitButtonLabel = $field->title;
        }
        return null;
    }
}
