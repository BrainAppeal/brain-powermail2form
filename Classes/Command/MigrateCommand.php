<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Command;

use BrainAppeal\Powermail2form\Converter\PrototypeDefaultsProviderInterface;
use BrainAppeal\Powermail2form\Domain\Dto\MigrationOptions;
use BrainAppeal\Powermail2form\Domain\Dto\MigrationReportEntry;
use BrainAppeal\Powermail2form\Repository\PowermailRepository;
use BrainAppeal\Powermail2form\Service\MigrationService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\ServerRequest;

final class MigrateCommand extends Command
{
    public function __construct(
        private readonly MigrationService $migrationService,
        private readonly PowermailRepository $powermailRepository,
        private readonly PrototypeDefaultsProviderInterface $prototypeDefaults,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setHelp(
                'Converts powermail forms (tx_powermail_domain_model_form/page/field) into EXT:form definitions ' .
                'and switches powermail plugins (CType powermail_pi1) to EXT:form plugins. ' .
                'Mail settings are taken from the powermail plugin FlexForm; plugins with differing mail settings ' .
                'result in separate form definitions. Run with --dry-run and --dump-dir first to review the result.'
            )
            ->addOption('form', 'f', InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Only migrate the powermail form(s) with these uids')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Convert only, do not write form definitions or content elements')
            ->addOption('skip-content', null, InputOption::VALUE_NONE, 'Create form definitions but leave powermail plugins untouched')
            ->addOption('conflict', null, InputOption::VALUE_REQUIRED, 'Plugins with different mail settings: "override" (one form, differences become FlexForm finisher overrides, fallback: copy), "duplicate" (one form per variant), "first" (most common settings for all)', MigrationOptions::CONFLICT_OVERRIDE)
            ->addOption('sender-address', null, InputOption::VALUE_REQUIRED, 'From address for mails to the receiver (default: $GLOBALS[TYPO3_CONF_VARS][MAIL][defaultMailFromAddress])')
            ->addOption('sender-name', null, InputOption::VALUE_REQUIRED, 'From name for mails to the receiver (default: $GLOBALS[TYPO3_CONF_VARS][MAIL][defaultMailFromName])')
            ->addOption('upload-folder', null, InputOption::VALUE_REQUIRED, 'saveToFileMount for file upload elements', '1:/user_upload/')
            ->addOption('mime-types', null, InputOption::VALUE_REQUIRED, 'Comma separated allowed mime types for file upload elements', 'application/pdf,image/jpeg,image/png')
            ->addOption('default-receiver', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Receiver email address(es) for plugins without receiver (powermail used its TypoScript default receiver)')
            ->addOption('summary-label', null, InputOption::VALUE_REQUIRED, 'Label of the summary page created for powermail "confirmation page"', 'Summary')
            ->addOption('optin-finisher', null, InputOption::VALUE_REQUIRED, 'Finisher identifier for powermail plugins with double opt-in. Default: "DoubleOptIn" if the finisher is available (EXT:brain_form_plus), "none" drops the double opt-in')
            ->addOption('results-finisher', null, InputOption::VALUE_REQUIRED, 'Finisher identifier that stores the submissions (powermail stored every mail). Default: "FormToDatabase" if the finisher is available (EXT:form_to_database), "none" adds no such finisher')
            ->addOption('optin-subject', null, InputOption::VALUE_REQUIRED, 'Subject of the double opt-in confirmation mail', 'Please confirm your submission')
            ->addOption('storage', null, InputOption::VALUE_REQUIRED, 'EXT:form storage type identifier. The file based storage (YAML in file mounts) is deprecated since TYPO3 14.2; use "database"', 'database')
            ->addOption('storage-location', null, InputOption::VALUE_REQUIRED, 'Storage location (pid for database storage, folder like "1:/forms/" for file mounts)', '0')
            ->addOption('dump-dir', null, InputOption::VALUE_REQUIRED, 'Write every generated definition as <identifier>.form.yaml into this directory')
            ->addOption('report', null, InputOption::VALUE_REQUIRED, 'Write a JSON report to this file');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        Bootstrap::initializeBackendAuthentication();
        // ConfigurationManager (form settings, prototypes) and DataHandler need a request
        $request = new ServerRequest('https://localhost/', 'GET');
        $request = $request
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE)
            ->withAttribute('normalizedParams', NormalizedParams::createFromRequest($request));
        $GLOBALS['TYPO3_REQUEST'] = $request;

        if (!$this->powermailRepository->tablesExist()) {
            $io->error('The powermail tables (tx_powermail_domain_model_form/page/field) do not exist in this database.');
            return Command::FAILURE;
        }

        $conflictMode = (string)$input->getOption('conflict');
        if (!in_array($conflictMode, MigrationOptions::CONFLICT_MODES, true)) {
            $io->error(sprintf('Invalid --conflict value "%s". Allowed: %s.', $conflictMode, implode(', ', MigrationOptions::CONFLICT_MODES)));
            return Command::INVALID;
        }

        $doubleOptInFinisher = trim((string)($input->getOption('optin-finisher') ?? 'DoubleOptIn'));
        if ($doubleOptInFinisher === 'none' || !$this->prototypeDefaults->hasFinisher($doubleOptInFinisher)) {
            if ($input->getOption('optin-finisher') !== null && $doubleOptInFinisher !== 'none') {
                $io->error(sprintf('The finisher "%s" (--optin-finisher) is not defined in the EXT:form prototype "standard".', $doubleOptInFinisher));
                return Command::INVALID;
            }
            $doubleOptInFinisher = '';
        }

        $resultsFinisher = trim((string)($input->getOption('results-finisher') ?? 'FormToDatabase'));
        if ($resultsFinisher === 'none' || !$this->prototypeDefaults->hasFinisher($resultsFinisher)) {
            if ($input->getOption('results-finisher') !== null && $resultsFinisher !== 'none') {
                $io->error(sprintf('The finisher "%s" (--results-finisher) is not defined in the EXT:form prototype "standard".', $resultsFinisher));
                return Command::INVALID;
            }
            $resultsFinisher = '';
        }

        $options = new MigrationOptions(
            formUids: array_values(array_filter(array_map('intval', (array)$input->getOption('form')))),
            dryRun: (bool)$input->getOption('dry-run'),
            skipContent: (bool)$input->getOption('skip-content'),
            conflictMode: $conflictMode,
            senderAddress: trim((string)($input->getOption('sender-address') ?? $GLOBALS['TYPO3_CONF_VARS']['MAIL']['defaultMailFromAddress'] ?? '')),
            senderName: trim((string)($input->getOption('sender-name') ?? $GLOBALS['TYPO3_CONF_VARS']['MAIL']['defaultMailFromName'] ?? '')),
            uploadFolder: (string)$input->getOption('upload-folder'),
            allowedMimeTypes: array_values(array_filter(array_map('trim', explode(',', (string)$input->getOption('mime-types'))))),
            dumpDirectory: $input->getOption('dump-dir') !== null ? (string)$input->getOption('dump-dir') : null,
            storage: (string)$input->getOption('storage'),
            storageLocation: (string)$input->getOption('storage-location'),
            summaryPageLabel: (string)$input->getOption('summary-label'),
            doubleOptInFinisher: $doubleOptInFinisher,
            resultsFinisher: $resultsFinisher,
            doubleOptInSubject: trim((string)$input->getOption('optin-subject')),
            defaultReceivers: array_values(array_filter(array_map('trim', (array)$input->getOption('default-receiver')), static fn(string $address): bool => filter_var($address, FILTER_VALIDATE_EMAIL) !== false)),
        );

        $io->title($options->dryRun ? 'powermail => EXT:form migration (dry run)' : 'powermail => EXT:form migration');
        $io->writeln(sprintf(
            ' Submissions: %s',
            $options->resultsFinisher !== ''
                ? sprintf('every form with a plugin gets the finisher "%s" (powermail stored every mail).', $options->resultsFinisher)
                : 'not stored in the database (powermail stored every mail; install EXT:form_to_database for its "FormToDatabase" finisher).'
        ));

        $report = $this->migrationService->migrate($options, static function (MigrationReportEntry $entry) use ($io): void {
            $io->writeln(sprintf(
                ' %s form #%d "%s" => %s%s',
                $entry->status === MigrationReportEntry::STATUS_ERROR ? '<error>✗</error>' : '<info>✓</info>',
                $entry->formUid,
                $entry->formTitle,
                $entry->identifier,
                $entry->persistenceIdentifier !== null ? ' (form_definition:' . $entry->persistenceIdentifier . ')' : ''
            ));
        });

        $io->newLine();
        $rows = [];
        foreach ($report->getEntries() as $entry) {
            $rows[] = [
                $entry->formUid,
                $entry->formTitle,
                $entry->identifier,
                $entry->persistenceIdentifier ?? '-',
                implode(', ', $entry->pluginUids) ?: '-',
                $entry->status . ($entry->error !== null ? ': ' . $entry->error : ''),
                count($entry->warnings),
            ];
        }
        $io->table(['powermail', 'Title', 'Identifier', 'form_definition', 'Plugins (tt_content)', 'Status', 'Warnings'], $rows);

        foreach ($report->getEntries() as $entry) {
            if ($entry->warnings === [] && $entry->pluginOverrides === [] && $entry->dumpPath === null) {
                continue;
            }
            $io->section(sprintf('Form #%d "%s" (%s)', $entry->formUid, $entry->formTitle, $entry->identifier));
            if ($entry->dumpPath !== null) {
                $io->text('Definition dumped to ' . $entry->dumpPath);
            }
            foreach ($entry->pluginOverrides as $pluginUid => $overriddenOptions) {
                $io->text(sprintf('Plugin #%d: finisher overrides for %s', $pluginUid, implode(', ', $overriddenOptions)));
            }
            if ($entry->warnings !== []) {
                $io->listing($entry->warnings);
            }
        }
        if ($report->getGlobalWarnings() !== []) {
            $io->section('General warnings');
            $io->listing($report->getGlobalWarnings());
        }

        $reportFile = $input->getOption('report');
        if ($reportFile !== null) {
            file_put_contents((string)$reportFile, json_encode($report->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            $io->note('Report written to ' . $reportFile);
        }

        $summary = sprintf('%d form definition(s) %s, %d warning(s).', count($report->getEntries()), $options->dryRun ? 'would be created' : 'processed', $report->countWarnings());
        if ($report->hasErrors()) {
            $io->error($summary . ' Some forms could not be migrated, see status column.');
            return Command::FAILURE;
        }
        $io->success($summary);
        return Command::SUCCESS;
    }
}
