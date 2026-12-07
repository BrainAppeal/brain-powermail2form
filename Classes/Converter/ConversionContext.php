<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Converter;

use BrainAppeal\Powermail2form\Domain\Dto\MigrationOptions;
use BrainAppeal\Powermail2form\Domain\Dto\PluginConfiguration;
use BrainAppeal\Powermail2form\Domain\Dto\PowermailField;
use BrainAppeal\Powermail2form\Domain\Dto\PowermailForm;

/**
 * Mutable state collected while converting one powermail form.
 */
final class ConversionContext
{
    /** @var array<string, true> */
    private array $usedIdentifiers = [];

    /** @var array<string, string> powermail marker => EXT:form element identifier */
    private array $markerMap = [];

    /** @var list<string> */
    private array $warnings = [];

    /** @var array<int, string> powermail page uid => Page/Fieldset element identifier */
    private array $pageIdentifierMap = [];

    public ?string $submitButtonLabel = null;
    public ?string $senderEmailIdentifier = null;
    public ?string $senderNameIdentifier = null;

    /** @var list<string> all elements flagged as "sender name" (powermail joins them with a space) */
    public array $senderNameIdentifiers = [];

    public function __construct(
        public readonly PowermailForm $form,
        public readonly ?PluginConfiguration $plugin,
        public readonly MigrationOptions $options,
    ) {}

    public function addWarning(string $message, ?PowermailField $field = null): void
    {
        $this->warnings[] = $field === null ? $message : ucfirst($field->describe()) . ': ' . $message;
    }

    /**
     * @return list<string>
     */
    public function getWarnings(): array
    {
        return $this->warnings;
    }

    /**
     * Reserves a unique element identifier, appending a numeric suffix on collisions.
     */
    public function reserveIdentifier(string $identifier): string
    {
        $candidate = $identifier;
        $counter = 1;
        while (isset($this->usedIdentifiers[$candidate])) {
            $counter++;
            $candidate = $identifier . '-' . $counter;
        }
        $this->usedIdentifiers[$candidate] = true;
        return $candidate;
    }

    public function mapMarker(string $marker, string $identifier): void
    {
        if ($marker !== '') {
            $this->markerMap[$marker] = $identifier;
        }
    }

    public function mapPage(int $pageUid, string $identifier): void
    {
        $this->pageIdentifierMap[$pageUid] = $identifier;
    }

    /**
     * @return array<int, string>
     */
    public function getPageIdentifierMap(): array
    {
        return $this->pageIdentifierMap;
    }

    public function getIdentifierForMarker(string $marker): ?string
    {
        return $this->markerMap[$marker] ?? null;
    }

    /**
     * @return array<string, string>
     */
    public function getMarkerMap(): array
    {
        return $this->markerMap;
    }
}
