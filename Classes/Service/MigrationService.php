<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Service;

use BrainAppeal\Powermail2form\Converter\FinisherOverrideResolver;
use BrainAppeal\Powermail2form\Converter\FormConverter;
use BrainAppeal\Powermail2form\Domain\Dto\MigrationOptions;
use BrainAppeal\Powermail2form\Domain\Dto\MigrationReport;
use BrainAppeal\Powermail2form\Domain\Dto\MigrationReportEntry;
use BrainAppeal\Powermail2form\Domain\Dto\PluginConfiguration;
use BrainAppeal\Powermail2form\Domain\Dto\PowermailForm;
use BrainAppeal\Powermail2form\Event\AfterFormMigratedEvent;
use BrainAppeal\Powermail2form\Repository\PluginRepository;
use BrainAppeal\Powermail2form\Repository\PowermailRepository;
use Psr\EventDispatcher\EventDispatcherInterface;
use TYPO3\CMS\Form\Mvc\Persistence\FormPersistenceManagerInterface;

/**
 * Orchestrates the migration: powermail forms + plugins => EXT:form definitions + form plugins.
 *
 * Form definitions are written through the FormPersistenceManagerInterface, so every
 * registered storage adapter (core database storage, file mounts, third party adapters) works.
 */
final readonly class MigrationService
{
    public function __construct(
        private PowermailRepository $powermailRepository,
        private PluginRepository $pluginRepository,
        private FormConverter $formConverter,
        private FinisherOverrideResolver $finisherOverrideResolver,
        private FormPersistenceManagerInterface $formPersistenceManager,
        private ContentElementMigrator $contentElementMigrator,
        private DefinitionDumper $definitionDumper,
        private EventDispatcherInterface $eventDispatcher,
    ) {}

    /**
     * @param callable(MigrationReportEntry): void|null $onEntry Progress callback
     */
    public function migrate(MigrationOptions $options, ?callable $onEntry = null): MigrationReport
    {
        $report = new MigrationReport();

        $forms = $this->powermailRepository->findForms($options->formUids);
        $plugins = $this->pluginRepository->findAll();
        $pluginsByForm = $this->groupPluginsByForm($plugins, $forms, $this->powermailRepository->findAllFormUids(), $report);

        foreach ($forms as $form) {
            $targets = $this->planTargets($form, $pluginsByForm[$form->uid] ?? [], $options, $report);
            $targetCount = count($targets);
            foreach ($targets as $index => $target) {
                $entry = $this->migrateTarget($form, $target, $index + 1, $targetCount, $options);
                $report->addEntry($entry);
                if ($onEntry !== null) {
                    $onEntry($entry);
                }
            }
        }

        return $report;
    }

    /**
     * Decides how many form definitions a powermail form needs and which plugins belong to each.
     *
     * Plugins are grouped by their mail settings. The largest group is the primary definition.
     * Depending on the conflict mode, other groups either become FlexForm finisher overrides of
     * the primary definition, separate definitions, or are simply attached to the primary one.
     *
     * @param list<PluginConfiguration> $plugins
     * @return list<array{plugin: PluginConfiguration|null, plugins: list<PluginConfiguration>, overrides: array<int, array<string, array<string, mixed>>>, warnings: list<string>}>
     */
    private function planTargets(PowermailForm $form, array $plugins, MigrationOptions $options, MigrationReport $report): array
    {
        if ($plugins === []) {
            return [['plugin' => null, 'plugins' => [], 'overrides' => [], 'warnings' => []]];
        }

        $groups = [];
        foreach ($plugins as $plugin) {
            $groups[$plugin->getDefinitionFingerprint()][] = $plugin;
        }
        $groups = array_values($groups);
        usort($groups, static fn(array $a, array $b): int => count($b) <=> count($a));

        $primary = ['plugin' => $groups[0][0], 'plugins' => $groups[0], 'overrides' => [], 'warnings' => []];
        if (count($groups) === 1) {
            return [$primary];
        }

        if ($options->conflictMode === MigrationOptions::CONFLICT_FIRST) {
            $primary['plugins'] = $plugins;
            $primary['warnings'][] = sprintf(
                '%d plugins with %d different mail configurations; the settings of %s were used for all of them (--conflict=first).',
                count($plugins),
                count($groups),
                $groups[0][0]->describe()
            );
            return [$primary];
        }

        $targets = [$primary];
        $primaryResult = null;
        foreach (array_slice($groups, 1) as $group) {
            if ($options->conflictMode === MigrationOptions::CONFLICT_OVERRIDE) {
                $primaryResult ??= $this->formConverter->convert($form, $groups[0][0], $options);
                $variantResult = $this->formConverter->convert($form, $group[0], $options);
                $overrides = $this->finisherOverrideResolver->resolve($primaryResult->definition['finishers'], $variantResult->definition['finishers']);
                if ($overrides !== null) {
                    foreach ($group as $plugin) {
                        $targets[0]['plugins'][] = $plugin;
                        $targets[0]['overrides'][$plugin->uid] = $overrides;
                    }
                    foreach (array_diff($variantResult->warnings, $primaryResult->warnings) as $warning) {
                        $targets[0]['warnings'][] = sprintf('%s (finisher overrides): %s', ucfirst($group[0]->describe()), $warning);
                    }
                    continue;
                }
                $targets[] = [
                    'plugin' => $group[0],
                    'plugins' => $group,
                    'overrides' => [],
                    'warnings' => [sprintf(
                        'The mail settings of %s differ from the primary configuration in a way that can not be expressed as finisher overrides; a separate form definition was created.',
                        $group[0]->describe()
                    )],
                ];
                continue;
            }
            $targets[] = ['plugin' => $group[0], 'plugins' => $group, 'overrides' => [], 'warnings' => []];
        }

        if (count($targets) > 1) {
            foreach ($targets as $index => $target) {
                $targets[$index]['warnings'][] = sprintf(
                    'Variant %d of %d: plugins using this form have different mail settings, therefore separate form definitions were created (plugins: %s).',
                    $index + 1,
                    count($targets),
                    implode(', ', $this->collectPluginUids($target['plugins']))
                );
            }
        }

        return $targets;
    }

    /**
     * @param array{plugin: PluginConfiguration|null, plugins: list<PluginConfiguration>, overrides: array<int, array<string, array<string, mixed>>>, warnings: list<string>} $target
     */
    private function migrateTarget(PowermailForm $form, array $target, int $variantIndex, int $variantCount, MigrationOptions $options): MigrationReportEntry
    {
        $plugin = $target['plugin'];
        $pluginUids = $this->collectPluginUids($target['plugins']);
        $result = $this->formConverter->convert($form, $plugin, $options);
        $definition = $result->definition;
        $warnings = array_merge($result->warnings, $target['warnings']);

        if ($variantCount > 1) {
            $definition['identifier'] .= '-' . $variantIndex;
            $definition['label'] .= ' (' . $variantIndex . ')';
        }

        $pluginOverrides = [];
        foreach ($target['plugins'] as $usedPlugin) {
            $overrideSpec = $target['overrides'][$usedPlugin->uid] ?? [];
            if ($overrideSpec !== []) {
                $overriddenOptions = [];
                foreach ($overrideSpec as $finisherIdentifier => $finisherOptions) {
                    foreach (array_keys($finisherOptions) as $option) {
                        $overriddenOptions[] = $finisherIdentifier . '.' . $option;
                    }
                }
                $pluginOverrides[$usedPlugin->uid] = $overriddenOptions;
                foreach ($usedPlugin->translations as $translation) {
                    $pluginOverrides[$translation->uid] = $overriddenOptions;
                }
            }
            foreach ($usedPlugin->translations as $translation) {
                if ($translation->getDefinitionFingerprint() !== $usedPlugin->getDefinitionFingerprint()) {
                    $warnings[] = sprintf(
                        'Localized %s (language %d) has different mail settings than its default language record; the localized settings were not migrated.',
                        $translation->describe(),
                        $translation->sysLanguageUid
                    );
                }
            }
        }

        $entry = new MigrationReportEntry(
            formUid: $form->uid,
            formTitle: $form->title,
            variant: $variantIndex,
            identifier: $definition['identifier'],
            persistenceIdentifier: null,
            pluginUids: $pluginUids,
            pluginOverrides: $pluginOverrides,
            warnings: $warnings,
            status: $options->dryRun ? MigrationReportEntry::STATUS_DRY_RUN : MigrationReportEntry::STATUS_CREATED,
        );

        try {
            if (!$options->dryRun) {
                $definition['identifier'] = $this->formPersistenceManager->getUniqueIdentifier($definition['identifier']);
                $entry->identifier = $definition['identifier'];
                $newPersistenceIdentifier = $this->formPersistenceManager->getUniquePersistenceIdentifier(
                    $options->storage,
                    $definition['identifier'],
                    $options->storageLocation
                );
                $saved = $this->formPersistenceManager->save($newPersistenceIdentifier, $definition, [], $options->storageLocation);
                $entry->persistenceIdentifier = $saved->identifier;

                if (!$options->skipContent) {
                    foreach ($target['plugins'] as $usedPlugin) {
                        $overrides = $target['overrides'][$usedPlugin->uid] ?? [];
                        $this->contentElementMigrator->migrate($usedPlugin->uid, $saved->identifier, $definition['identifier'], $definition['prototypeName'] ?? 'standard', $overrides);
                        foreach ($usedPlugin->translations as $translation) {
                            $this->contentElementMigrator->migrate($translation->uid, $saved->identifier, $definition['identifier'], $definition['prototypeName'] ?? 'standard', $overrides);
                        }
                    }
                }
            }

            if ($options->dumpDirectory !== null) {
                $entry->dumpPath = $this->definitionDumper->dump($definition, $options->dumpDirectory, $definition['identifier']);
            }

            $this->eventDispatcher->dispatch(new AfterFormMigratedEvent(
                $form,
                $plugin,
                $definition,
                $entry->persistenceIdentifier,
                $pluginUids,
                $options->dryRun,
                $result->markerMap,
                $result->pageIdentifierMap
            ));
        } catch (\Throwable $exception) {
            $entry->status = MigrationReportEntry::STATUS_ERROR;
            $entry->error = $exception->getMessage();
        }

        return $entry;
    }

    /**
     * @param list<PluginConfiguration> $plugins
     * @param list<PowermailForm> $forms Forms of this run
     * @param list<int> $existingFormUids All powermail form uids in the database
     * @return array<int, list<PluginConfiguration>>
     */
    private function groupPluginsByForm(array $plugins, array $forms, array $existingFormUids, MigrationReport $report): array
    {
        $knownFormUids = array_map(static fn(PowermailForm $form): int => $form->uid, $forms);
        $grouped = [];
        foreach ($plugins as $plugin) {
            $formUid = $plugin->getFormUid();
            if ($formUid === 0) {
                $report->addGlobalWarning(sprintf('%s references no form and was skipped.', ucfirst($plugin->describe())));
                continue;
            }
            if (count($plugin->formUids) > 1) {
                $report->addGlobalWarning(sprintf('%s references several forms (%s); only form #%d is used.', ucfirst($plugin->describe()), implode(', ', $plugin->formUids), $formUid));
            }
            if (!in_array($formUid, $knownFormUids, true)) {
                if (!in_array($formUid, $existingFormUids, true)) {
                    $report->addGlobalWarning(sprintf('%s references form #%d which does not exist; plugin was skipped.', ucfirst($plugin->describe()), $formUid));
                }
                continue;
            }
            $grouped[$formUid][] = $plugin;
        }
        return $grouped;
    }

    /**
     * @param list<PluginConfiguration> $plugins
     * @return list<int>
     */
    private function collectPluginUids(array $plugins): array
    {
        $uids = [];
        foreach ($plugins as $plugin) {
            $uids[] = $plugin->uid;
            foreach ($plugin->translations as $translation) {
                $uids[] = $translation->uid;
            }
        }
        return $uids;
    }
}
