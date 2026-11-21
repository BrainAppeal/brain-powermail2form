<?php

declare(strict_types=1);

namespace BrainAppeal\Powermail2form\Converter;

/**
 * Provides configuration of the EXT:form "standard" prototype, e.g. the default
 * containerClassAttribute of a Text element or the finisher options that can be
 * overridden in the plugin FlexForm.
 */
interface PrototypeDefaultsProviderInterface
{
    public function getDefaultProperty(string $elementType, string $property): ?string;

    /**
     * FormEngine elements of a finisher (prototypes.standard.finishersDefinition.<finisher>.FormEngine.elements)
     * or null when the prototype configuration is not available.
     *
     * @return array<string, array<string, mixed>>|null
     */
    public function getFinisherFormEngineElements(string $finisherIdentifier): ?array;
}
