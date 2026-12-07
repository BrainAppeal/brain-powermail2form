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

final class FieldConverterRegistry
{
    /** @var list<FieldConverterInterface> */
    private array $converters;

    /**
     * @param iterable<FieldConverterInterface> $converters
     */
    public function __construct(iterable $converters)
    {
        $this->converters = [...$converters];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function convert(PowermailField $field, ConversionContext $context): ?array
    {
        foreach ($this->converters as $converter) {
            if ($converter->supports($field)) {
                return $converter->convert($field, $context);
            }
        }
        $context->addWarning(sprintf('field type "%s" is not supported and was skipped.', $field->type), $field);
        return null;
    }
}
