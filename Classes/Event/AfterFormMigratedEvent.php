<?php

declare(strict_types=1);

namespace BrainAppeal\Powermail2form\Event;

use BrainAppeal\Powermail2form\Domain\Dto\PluginConfiguration;
use BrainAppeal\Powermail2form\Domain\Dto\PowermailForm;

/**
 * Dispatched after a form definition was persisted (or would have been persisted in dry-run mode).
 *
 * Intended for extensions providing record based translations for EXT:form: the powermail form
 * DTO still carries the raw localized rows (PowermailForm::$translations etc.), so a listener can
 * create translated records for the new persistence identifier.
 */
final readonly class AfterFormMigratedEvent
{
    /**
     * @param array<string, mixed> $definition
     * @param list<int> $pluginUids
     */
    public function __construct(
        public PowermailForm $powermailForm,
        public ?PluginConfiguration $pluginConfiguration,
        public array $definition,
        public ?string $persistenceIdentifier,
        public array $pluginUids,
        public bool $dryRun,
    ) {}
}
