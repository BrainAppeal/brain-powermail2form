<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Converter;

use BrainAppeal\Powermail2form\Converter\Field\FieldConverterRegistry;
use BrainAppeal\Powermail2form\Domain\Dto\ConversionResult;
use BrainAppeal\Powermail2form\Domain\Dto\MigrationOptions;
use BrainAppeal\Powermail2form\Domain\Dto\PluginConfiguration;
use BrainAppeal\Powermail2form\Domain\Dto\PowermailForm;
use BrainAppeal\Powermail2form\Domain\Dto\PowermailPage;
use BrainAppeal\Powermail2form\Event\AfterFormDefinitionConvertedEvent;
use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * Converts one powermail form (+ optional plugin configuration) into an EXT:form definition array.
 */
final readonly class FormConverter
{
    public function __construct(
        private FieldConverterRegistry $fieldConverterRegistry,
        private FinisherConverter $finisherConverter,
        private IdentifierBuilder $identifierBuilder,
        private EventDispatcherInterface $eventDispatcher,
    ) {}

    public function convert(PowermailForm $form, ?PluginConfiguration $plugin, MigrationOptions $options): ConversionResult
    {
        $context = new ConversionContext($form, $plugin, $options);

        if ($form->hidden) {
            $context->addWarning('The powermail form is hidden.');
        }
        if ($form->hasTranslations()) {
            $context->addWarning('The powermail form has localized records. EXT:form itself has no record based translations; they are only migrated when an extension handling AfterFormMigratedEvent (e.g. brain_form_plus) is installed.');
        }
        foreach ($form->getAllFields() as $field) {
            if ($field->createFromTyposcript !== '') {
                $context->addWarning('options are created from TypoScript (' . $field->createFromTyposcript . '); this is not supported.', $field);
            }
        }

        $pages = array_values(array_filter($form->pages, static function (PowermailPage $page) use ($context): bool {
            if ($page->hidden) {
                $context->addWarning(sprintf('Page #%d "%s" is hidden and was skipped.', $page->uid, $page->title));
                return false;
            }
            return true;
        }));

        $multiStep = $plugin !== null && $plugin->moreSteps && count($pages) > 1;
        $renderables = $multiStep
            ? $this->buildMultiStepPages($pages, $context)
            : $this->buildSinglePage($pages, $context);

        if ($plugin !== null && $plugin->confirmation) {
            $renderables[] = [
                'identifier' => $context->reserveIdentifier('summarypage'),
                'type' => 'SummaryPage',
                'label' => $options->summaryPageLabel,
            ];
        }

        $definition = [
            'type' => 'Form',
            'identifier' => $this->identifierBuilder->buildFormIdentifier($form->title),
            'label' => $form->title !== '' ? $form->title : 'Powermail form ' . $form->uid,
            'prototypeName' => 'standard',
            'renderingOptions' => [],
            'finishers' => $this->finisherConverter->convert($context),
            'renderables' => $renderables,
        ];
        if ($context->submitButtonLabel !== null && $context->submitButtonLabel !== '') {
            $definition['renderingOptions']['submitButtonLabel'] = $context->submitButtonLabel;
        }
        // the form root has no "properties": CSS classes and attributes are rendering options
        if ($form->css !== '') {
            $definition['renderingOptions']['cssClass'] = $form->css;
        }
        if (in_array($form->autocompleteToken, ['on', 'off'], true)) {
            $definition['renderingOptions']['fluidAdditionalAttributes']['autocomplete'] = $form->autocompleteToken;
        }
        if ($definition['renderingOptions'] === []) {
            unset($definition['renderingOptions']);
        }

        $event = $this->eventDispatcher->dispatch(new AfterFormDefinitionConvertedEvent($form, $plugin, $definition, $context));

        return new ConversionResult($event->getDefinition(), $context->getWarnings(), $context->getMarkerMap(), $context->getPageIdentifierMap());
    }

    /**
     * @param list<PowermailPage> $pages
     * @return list<array<string, mixed>>
     */
    private function buildMultiStepPages(array $pages, ConversionContext $context): array
    {
        $renderables = [];
        foreach ($pages as $index => $page) {
            $pageIdentifier = $context->reserveIdentifier('page-' . ($index + 1));
            $context->mapPage($page->uid, $pageIdentifier);
            $renderables[] = $this->applyPageCss($page, [
                'identifier' => $pageIdentifier,
                'type' => 'Page',
                'label' => $page->title !== '' ? $page->title : 'Page ' . ($index + 1),
                'renderables' => $this->convertFields($page, $context),
            ]);
        }
        return $renderables;
    }

    /**
     * powermail renders all pages on one step unless "more steps" is enabled.
     * Multiple powermail pages therefore become fieldsets on a single EXT:form page.
     *
     * @param list<PowermailPage> $pages
     * @return list<array<string, mixed>>
     */
    private function buildSinglePage(array $pages, ConversionContext $context): array
    {
        $pageIdentifier = $context->reserveIdentifier('page-1');
        $elements = [];
        if (count($pages) === 1) {
            $context->mapPage($pages[0]->uid, $pageIdentifier);
            $elements = $this->convertFields($pages[0], $context);
        } else {
            foreach ($pages as $index => $page) {
                $fieldsetIdentifier = $context->reserveIdentifier('fieldset-' . ($index + 1));
                $context->mapPage($page->uid, $fieldsetIdentifier);
                $elements[] = $this->applyPageCss($page, [
                    'identifier' => $fieldsetIdentifier,
                    'type' => 'Fieldset',
                    'label' => $page->title,
                    'renderables' => $this->convertFields($page, $context),
                ]);
            }
        }

        $page = [
            'identifier' => $pageIdentifier,
            'type' => 'Page',
            'label' => count($pages) === 1 && $pages[0]->title !== '' ? $pages[0]->title : 'Page 1',
            'renderables' => $elements,
        ];
        return [count($pages) === 1 ? $this->applyPageCss($pages[0], $page) : $page];
    }

    /**
     * The powermail page CSS class (e.g. "nolabel") becomes "cssClass" of the Page or Fieldset.
     * Pages have no "properties" in EXT:form (they would be dropped), so they use rendering options.
     *
     * @param array<string, mixed> $element
     * @return array<string, mixed>
     */
    private function applyPageCss(PowermailPage $page, array $element): array
    {
        if ($page->css !== '') {
            $element[$element['type'] === 'Page' ? 'renderingOptions' : 'properties']['cssClass'] = $page->css;
        }
        return $element;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function convertFields(PowermailPage $page, ConversionContext $context): array
    {
        $elements = [];
        foreach ($page->fields as $field) {
            if ($field->hidden) {
                $context->addWarning('is hidden and was skipped.', $field);
                continue;
            }
            $element = $this->fieldConverterRegistry->convert($field, $context);
            if ($element !== null) {
                $elements[] = $element;
            }
        }
        return $elements;
    }
}
