<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Event;

use BrainAppeal\Powermail2form\Domain\Dto\PluginConfiguration;
use BrainAppeal\Powermail2form\Domain\Dto\PowermailForm;

/**
 * Dispatched after a form definition was persisted (or would have been persisted in dry-run mode).
 *
 * Intended for extensions providing record based translations for EXT:form: the powermail form
 * DTO still carries the raw localized rows (PowermailForm::$translations etc.), so a listener can
 * create translated records for the new persistence identifier. $markerMap and $pageIdentifierMap
 * tell which element identifier belongs to which powermail field/page.
 */
final readonly class AfterFormMigratedEvent
{
    /**
     * @param array<string, mixed> $definition
     * @param list<int> $pluginUids
     * @param array<string, string> $markerMap powermail field marker => element identifier
     * @param array<int, string> $pageIdentifierMap powermail page uid => identifier of the Page/Fieldset element
     */
    public function __construct(
        public PowermailForm $powermailForm,
        public ?PluginConfiguration $pluginConfiguration,
        public array $definition,
        public ?string $persistenceIdentifier,
        public array $pluginUids,
        public bool $dryRun,
        public array $markerMap = [],
        public array $pageIdentifierMap = [],
    ) {}
}
