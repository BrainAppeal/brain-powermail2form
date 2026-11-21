<?php

declare(strict_types=1);

namespace BrainAppeal\Powermail2form\Domain\Dto;

final readonly class ConversionResult
{
    /**
     * @param array<string, mixed> $definition EXT:form form definition array
     * @param list<string> $warnings
     */
    public function __construct(
        public array $definition,
        public array $warnings,
    ) {}
}
