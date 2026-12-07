<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Converter;

/**
 * Provides configuration of the EXT:form "standard" prototype, e.g. the finisher options that
 * can be overridden in the plugin FlexForm.
 */
interface PrototypeDefaultsProviderInterface
{
    /**
     * FormEngine elements of a finisher (prototypes.standard.finishersDefinition.<finisher>.FormEngine.elements)
     * or null when the prototype configuration is not available.
     *
     * @return array<string, array<string, mixed>>|null
     */
    public function getFinisherFormEngineElements(string $finisherIdentifier): ?array;

    /**
     * Whether the prototype defines this finisher (prototypes.standard.finishersDefinition.<finisher>).
     */
    public function hasFinisher(string $finisherIdentifier): bool;
}
