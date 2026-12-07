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
 * Converts one powermail field into an EXT:form element array.
 * Implementations are auto-registered via the tag "brain_powermail2form.field_converter".
 */
interface FieldConverterInterface
{
    public function supports(PowermailField $field): bool;

    /**
     * @return array<string, mixed>|null null = field produces no element (e.g. submit button)
     */
    public function convert(PowermailField $field, ConversionContext $context): ?array;
}
