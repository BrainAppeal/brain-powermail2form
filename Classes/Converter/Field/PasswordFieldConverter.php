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
