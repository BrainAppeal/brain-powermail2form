<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Event;

use BrainAppeal\Powermail2form\Converter\ConversionContext;
use BrainAppeal\Powermail2form\Domain\Dto\PluginConfiguration;
use BrainAppeal\Powermail2form\Domain\Dto\PowermailForm;

/**
 * Dispatched after a powermail form was converted to an EXT:form definition array and before it is saved.
 * Listeners may modify the definition (e.g. map custom powermail field types) or add warnings.
 */
final class AfterFormDefinitionConvertedEvent
{
    /**
     * @param array<string, mixed> $definition
     */
    public function __construct(
        private readonly PowermailForm $powermailForm,
        private readonly ?PluginConfiguration $pluginConfiguration,
        private array $definition,
        private readonly ConversionContext $context,
    ) {}

    public function getPowermailForm(): PowermailForm
    {
        return $this->powermailForm;
    }

    public function getPluginConfiguration(): ?PluginConfiguration
    {
        return $this->pluginConfiguration;
    }

    /**
     * @return array<string, mixed>
     */
    public function getDefinition(): array
    {
        return $this->definition;
    }

    /**
     * @param array<string, mixed> $definition
     */
    public function setDefinition(array $definition): void
    {
        $this->definition = $definition;
    }

    public function getContext(): ConversionContext
    {
        return $this->context;
    }
}
