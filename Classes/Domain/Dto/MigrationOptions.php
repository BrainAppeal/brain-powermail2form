<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Domain\Dto;

final readonly class MigrationOptions
{
    /** One form definition; plugins with differing mail settings get FlexForm finisher overrides, otherwise a copy */
    public const CONFLICT_OVERRIDE = 'override';
    /** One form definition per distinct plugin mail configuration */
    public const CONFLICT_DUPLICATE = 'duplicate';
    /** One form definition using the most common plugin mail configuration for all plugins */
    public const CONFLICT_FIRST = 'first';

    public const CONFLICT_MODES = [self::CONFLICT_OVERRIDE, self::CONFLICT_DUPLICATE, self::CONFLICT_FIRST];

    /**
     * @param list<int> $formUids Restrict migration to these powermail form uids (empty = all)
     * @param list<string> $allowedMimeTypes
     * @param list<string> $defaultReceivers Receiver addresses for plugins without receiver (powermail TypoScript default)
     * @param string $resultsFinisher Identifier of a finisher storing the submissions (EXT:form_to_database "FormToDatabase"), empty = not available
     * @param string $doubleOptInFinisher Identifier of a double opt-in finisher (EXT:brain_form_plus "DoubleOptIn"), empty = not available
     */
    public function __construct(
        public array $formUids = [],
        public bool $dryRun = false,
        public bool $skipContent = false,
        public string $conflictMode = self::CONFLICT_OVERRIDE,
        public string $senderAddress = '',
        public string $senderName = '',
        public string $uploadFolder = '1:/user_upload/',
        public array $allowedMimeTypes = ['application/pdf', 'image/jpeg', 'image/png'],
        public ?string $dumpDirectory = null,
        public string $storage = 'database',
        public string $storageLocation = '0',
        public string $summaryPageLabel = 'Summary',
        public array $defaultReceivers = [],
        public string $doubleOptInFinisher = '',
        public string $doubleOptInSubject = 'Please confirm your submission',
        public string $resultsFinisher = '',
    ) {}
}
