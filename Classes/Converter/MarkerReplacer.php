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
 * Converts powermail placeholders in mail texts to EXT:form placeholders.
 *
 *  - {powermail_all} / {powermail_rte} / {powermail_all_rte} => {formValues}
 *  - {marker}                                                => {elementIdentifier}
 */
final class MarkerReplacer
{
    private const FORM_VALUES_MARKERS = ['powermail_all', 'powermail_rte', 'powermail_all_rte'];

    public function replace(string $text, ConversionContext $context, bool $allowFormValues = true, string $subject = 'text'): string
    {
        if ($text === '') {
            return '';
        }
        $unknown = [];
        $result = (string)preg_replace_callback(
            '/\{([a-zA-Z0-9_.-]+)\}/',
            static function (array $matches) use ($context, $allowFormValues, &$unknown): string {
                $marker = $matches[1];
                if (in_array($marker, self::FORM_VALUES_MARKERS, true)) {
                    return $allowFormValues ? '{formValues}' : '';
                }
                $identifier = $context->getIdentifierForMarker($marker);
                if ($identifier !== null) {
                    return '{' . $identifier . '}';
                }
                if ($context->getIdentifierForMarker(explode('.', $marker)[0]) !== null) {
                    // e.g. {marker.0}: keep but map the base identifier
                    return '{' . $context->getIdentifierForMarker(explode('.', $marker)[0]) . substr($marker, strlen(explode('.', $marker)[0])) . '}';
                }
                $unknown[$marker] = true;
                return $matches[0];
            },
            $text
        );

        if (!$allowFormValues && preg_match('/\{(' . implode('|', self::FORM_VALUES_MARKERS) . ')\}/', $text)) {
            $context->addWarning(sprintf('%s: {powermail_all} is not supported here and was removed.', ucfirst($subject)));
        }
        foreach (array_keys($unknown) as $marker) {
            $context->addWarning(sprintf('%s: unknown placeholder {%s} kept as is.', ucfirst($subject), $marker));
        }

        return $result;
    }
}
