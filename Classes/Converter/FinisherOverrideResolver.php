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
 * Determines whether the finishers of a plugin variant can be expressed as FlexForm finisher
 * overrides ("Override finisher settings" in the EXT:form plugin) of the primary form definition.
 *
 * Only options that EXT:form exposes in the plugin FlexForm (FormEngine.elements of the finisher
 * definition) can be overridden. Everything else requires a separate form definition.
 */
final readonly class FinisherOverrideResolver
{
    /**
     * Fallback when the prototype configuration is not available (mirrors EXT:form 14.3 defaults).
     *
     * @var array<string, array<string, array<string, mixed>>>
     */
    private const FALLBACK_ELEMENTS = [
        'EmailToReceiver' => self::EMAIL_ELEMENTS,
        'EmailToSender' => self::EMAIL_ELEMENTS,
        'Confirmation' => ['contentElementUid' => [], 'message' => []],
        'Redirect' => ['pageUid' => [], 'additionalParameters' => [], 'fragment' => []],
    ];

    private const EMAIL_ELEMENTS = [
        'message' => [],
        'subject' => [],
        'recipients' => self::RECIPIENT_SECTION,
        'senderAddress' => [],
        'senderName' => [],
        'replyToRecipients' => self::RECIPIENT_SECTION,
        'carbonCopyRecipients' => self::RECIPIENT_SECTION,
        'blindCarbonCopyRecipients' => self::RECIPIENT_SECTION,
        'addHtmlPart' => [],
        'title' => [],
    ];

    private const RECIPIENT_SECTION = [
        'section' => true,
        'sectionItemKey' => 'email',
        'sectionItemValue' => 'name',
        'el' => ['_arrayContainer' => []],
    ];

    public function __construct(
        private PrototypeDefaultsProviderInterface $prototypeDefaults,
    ) {}

    /**
     * @param list<array<string, mixed>> $primaryFinishers Finishers of the persisted form definition
     * @param list<array<string, mixed>> $variantFinishers Finishers the plugin variant needs
     * @return array<string, array<string, array{section: bool, value: mixed, itemKey?: string, itemValue?: string, container?: string}>>|null
     *         finisherIdentifier => option => override spec; empty array = identical; null = not expressible as overrides
     */
    public function resolve(array $primaryFinishers, array $variantFinishers): ?array
    {
        $identifiers = array_column($primaryFinishers, 'identifier');
        if ($identifiers !== array_column($variantFinishers, 'identifier')) {
            return null;
        }
        if (count(array_unique($identifiers)) !== count($identifiers)) {
            return null;
        }

        $overrides = [];
        foreach ($primaryFinishers as $index => $primary) {
            $finisherIdentifier = (string)$primary['identifier'];
            $primaryOptions = $primary['options'] ?? [];
            $variantOptions = $variantFinishers[$index]['options'] ?? [];
            $elements = $this->getElements($finisherIdentifier);

            foreach (array_unique(array_merge(array_keys($primaryOptions), array_keys($variantOptions))) as $option) {
                $primaryValue = $primaryOptions[$option] ?? null;
                $variantValue = $variantOptions[$option] ?? null;
                if ($primaryValue === $variantValue) {
                    continue;
                }
                if ($elements === null || !isset($elements[$option])) {
                    return null;
                }
                $element = $elements[$option];
                if (!empty($element['section'])) {
                    if (!is_array($variantValue) || $variantValue === []) {
                        // EXT:form ignores empty sections, an existing list can not be removed via override
                        return null;
                    }
                    $overrides[$finisherIdentifier][$option] = [
                        'section' => true,
                        'itemKey' => (string)($element['sectionItemKey'] ?? 'email'),
                        'itemValue' => (string)($element['sectionItemValue'] ?? 'name'),
                        'container' => (string)(array_key_first($element['el'] ?? []) ?? '_arrayContainer'),
                        'value' => $variantValue,
                    ];
                    continue;
                }
                if (is_array($variantValue)) {
                    return null;
                }
                $overrides[$finisherIdentifier][$option] = [
                    'section' => false,
                    'value' => $this->scalarToFlexFormValue($variantValue),
                ];
            }
        }

        return $overrides;
    }

    /**
     * @return array<string, array<string, mixed>>|null
     */
    private function getElements(string $finisherIdentifier): ?array
    {
        $elements = $this->prototypeDefaults->getFinisherFormEngineElements($finisherIdentifier);
        if ($elements !== null) {
            return $elements;
        }
        return self::FALLBACK_ELEMENTS[$finisherIdentifier] ?? null;
    }

    private function scalarToFlexFormValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        return (string)$value;
    }
}
