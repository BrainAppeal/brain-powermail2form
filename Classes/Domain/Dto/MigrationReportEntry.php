<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Domain\Dto;

final class MigrationReportEntry
{
    public const STATUS_CREATED = 'created';
    public const STATUS_DRY_RUN = 'dry-run';
    public const STATUS_ERROR = 'error';

    /**
     * @param list<int> $pluginUids
     * @param array<int, list<string>> $pluginOverrides plugin uid => overridden finisher options ("EmailToReceiver.subject")
     * @param list<string> $warnings
     */
    public function __construct(
        public readonly int $formUid,
        public readonly string $formTitle,
        public readonly int $variant,
        public string $identifier,
        public ?string $persistenceIdentifier,
        public array $pluginUids,
        public array $pluginOverrides,
        public array $warnings,
        public string $status,
        public ?string $error = null,
        public ?string $dumpPath = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'formUid' => $this->formUid,
            'formTitle' => $this->formTitle,
            'variant' => $this->variant,
            'identifier' => $this->identifier,
            'persistenceIdentifier' => $this->persistenceIdentifier,
            'pluginUids' => $this->pluginUids,
            'pluginOverrides' => $this->pluginOverrides,
            'status' => $this->status,
            'error' => $this->error,
            'dumpPath' => $this->dumpPath,
            'warnings' => $this->warnings,
        ];
    }
}
