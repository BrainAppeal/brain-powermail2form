<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Domain\Dto;

final readonly class ConversionResult
{
    /**
     * @param array<string, mixed> $definition EXT:form form definition array
     * @param list<string> $warnings
     * @param array<string, string> $markerMap powermail field marker => element identifier
     * @param array<int, string> $pageIdentifierMap powermail page uid => identifier of the Page/Fieldset element
     */
    public function __construct(
        public array $definition,
        public array $warnings,
        public array $markerMap = [],
        public array $pageIdentifierMap = [],
    ) {}
}
