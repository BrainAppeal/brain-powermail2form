<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Converter\Field;

use BrainAppeal\Powermail2form\Converter\AutocompleteConverter;
use BrainAppeal\Powermail2form\Converter\ConversionContext;
use BrainAppeal\Powermail2form\Converter\IdentifierBuilder;
use BrainAppeal\Powermail2form\Converter\OptionsParser;
use BrainAppeal\Powermail2form\Converter\ValidationConverter;
use BrainAppeal\Powermail2form\Domain\Dto\PowermailField;

abstract class AbstractFieldConverter implements FieldConverterInterface
{
    public function __construct(
        protected readonly IdentifierBuilder $identifierBuilder,
        protected readonly ValidationConverter $validationConverter,
        protected readonly OptionsParser $optionsParser,
        protected readonly AutocompleteConverter $autocompleteConverter,
    ) {}

    /**
     * @return list<string>
     */
    abstract protected function getSupportedTypes(): array;

    public function supports(PowermailField $field): bool
    {
        return in_array($field->type, $this->getSupportedTypes(), true);
    }

    /**
     * Creates the element skeleton (identifier, type, label) and registers marker and sender flags.
     *
     * @return array<string, mixed>
     */
    protected function createElement(PowermailField $field, ConversionContext $context, string $type): array
    {
        $identifier = $context->reserveIdentifier(
            $this->identifierBuilder->buildElementIdentifier($field->marker, $field->title, $type . '-' . $field->uid)
        );
        $context->mapMarker($field->marker, $identifier);

        if ($field->senderEmail) {
            if ($context->senderEmailIdentifier === null) {
                $context->senderEmailIdentifier = $identifier;
            } else {
                $context->addWarning('is flagged as additional "sender email" field; only the first one is used.', $field);
            }
        }
        if ($field->senderName) {
            $context->senderNameIdentifier ??= $identifier;
            $context->senderNameIdentifiers[] = $identifier;
        }
        if ($field->feuserValue !== '') {
            $context->addWarning(sprintf('prefill from frontend user property "%s" is not supported.', $field->feuserValue), $field);
        }

        return [
            'identifier' => $identifier,
            'type' => $type,
            'label' => $field->title,
        ];
    }

    /**
     * @param array<string, mixed> $element
     * @return array<string, mixed>
     */
    protected function applyDescription(PowermailField $field, array $element): array
    {
        if (trim($field->description) !== '') {
            $element['properties']['elementDescription'] = trim($field->description);
        }
        return $element;
    }

    /**
     * @param array<string, mixed> $element
     * @return array<string, mixed>
     */
    protected function applyPlaceholder(PowermailField $field, array $element): array
    {
        if (trim($field->placeholder) !== '') {
            $element['properties']['fluidAdditionalAttributes']['placeholder'] = trim($field->placeholder);
        }
        return $element;
    }

    /**
     * @param array<string, mixed> $element
     * @return array<string, mixed>
     */
    protected function applyDefaultValue(PowermailField $field, array $element): array
    {
        if (trim($field->prefillValue) !== '') {
            $element['defaultValue'] = trim($field->prefillValue);
        }
        return $element;
    }

    /**
     * The powermail CSS class becomes "properties.cssClass": additional classes of the element
     * wrapper, rendered by the sitepackage templates next to the default classes of the element type.
     *
     * @param array<string, mixed> $element
     * @return array<string, mixed>
     */
    protected function applyCss(PowermailField $field, array $element): array
    {
        if ($field->css !== '') {
            $element['properties']['cssClass'] = $field->css;
        }
        return $element;
    }

    /**
     * @param array<string, mixed> $element
     * @return array<string, mixed>
     */
    protected function applyAutocomplete(PowermailField $field, array $element): array
    {
        $autocomplete = $this->autocompleteConverter->convert($field);
        if ($autocomplete !== '') {
            $element['properties']['fluidAdditionalAttributes']['autocomplete'] = $autocomplete;
        }
        return $element;
    }

    /**
     * @param array<string, mixed> $element
     * @return array<string, mixed>
     */
    protected function applyMandatory(PowermailField $field, array $element): array
    {
        return $this->validationConverter->applyMandatory($field, $element);
    }

    /**
     * @param array<string, mixed> $element
     * @return array<string, mixed>
     */
    protected function applyValidation(PowermailField $field, array $element, ConversionContext $context): array
    {
        return $this->validationConverter->applyValidation($field, $element, $context);
    }

    /**
     * Converts powermail options to the EXT:form "options" map (value => label).
     *
     * @param array<string, mixed> $element
     * @return array<string, mixed>
     */
    protected function applyOptions(PowermailField $field, array $element, ConversionContext $context, bool $multiple, bool $allowEmptyValueAsPrepend): array
    {
        $options = [];
        $selected = [];
        foreach ($this->optionsParser->parse($field->settings) as $option) {
            $value = $option['value'];
            if ($value === '') {
                if ($allowEmptyValueAsPrepend && !isset($element['properties']['prependOptionLabel'])) {
                    $element['properties']['prependOptionLabel'] = $option['label'];
                    continue;
                }
                $value = $option['label'];
            }
            if (isset($options[$value])) {
                $context->addWarning(sprintf('duplicate option value "%s"; only the first option is kept.', $value), $field);
                continue;
            }
            $options[$value] = $option['label'];
            if ($option['selected']) {
                $selected[] = $value;
            }
        }
        if ($options === []) {
            $context->addWarning('has no options.', $field);
        }
        $element['properties']['options'] = $options;
        if ($selected !== []) {
            $element['defaultValue'] = $multiple ? $selected : $selected[0];
        }
        return $element;
    }
}
