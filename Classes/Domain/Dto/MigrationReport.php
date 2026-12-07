<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Domain\Dto;

final class MigrationReport
{
    /** @var list<MigrationReportEntry> */
    private array $entries = [];

    /** @var list<string> */
    private array $globalWarnings = [];

    public function addEntry(MigrationReportEntry $entry): void
    {
        $this->entries[] = $entry;
    }

    public function addGlobalWarning(string $warning): void
    {
        $this->globalWarnings[] = $warning;
    }

    /**
     * @return list<MigrationReportEntry>
     */
    public function getEntries(): array
    {
        return $this->entries;
    }

    /**
     * @return list<string>
     */
    public function getGlobalWarnings(): array
    {
        return $this->globalWarnings;
    }

    public function hasErrors(): bool
    {
        foreach ($this->entries as $entry) {
            if ($entry->status === MigrationReportEntry::STATUS_ERROR) {
                return true;
            }
        }
        return false;
    }

    public function countWarnings(): int
    {
        $count = count($this->globalWarnings);
        foreach ($this->entries as $entry) {
            $count += count($entry->warnings);
        }
        return $count;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'generatedAt' => date(\DateTimeInterface::ATOM),
            'globalWarnings' => $this->globalWarnings,
            'forms' => array_map(static fn(MigrationReportEntry $entry): array => $entry->toArray(), $this->entries),
        ];
    }
}
