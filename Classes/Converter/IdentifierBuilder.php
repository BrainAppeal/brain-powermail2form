<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Converter;

final class IdentifierBuilder
{
    /**
     * Builds a form element identifier from a powermail marker (preferred) or the field title.
     * Allowed characters: a-z, A-Z, 0-9, "-" and "_"; must start with a letter.
     */
    public function buildElementIdentifier(string $marker, string $title, string $fallback = 'field'): string
    {
        $candidate = trim($marker) !== '' ? trim($marker) : $this->slugify($title, '_');
        $candidate = (string)preg_replace('/[^a-zA-Z0-9_-]/', '', $candidate);
        $candidate = trim($candidate, '-_');
        if ($candidate === '') {
            $candidate = $fallback;
        }
        if (!preg_match('/^[a-zA-Z]/', $candidate)) {
            $candidate = 'f-' . $candidate;
        }
        return $candidate;
    }

    /**
     * Builds the (globally unique, lowercase) form identifier from the powermail form title.
     */
    public function buildFormIdentifier(string $title, string $fallback = 'powermail-form'): string
    {
        $identifier = $this->slugify($title, '-');
        if ($identifier === '') {
            return $fallback;
        }
        if (!preg_match('/^[a-z]/', $identifier)) {
            $identifier = 'form-' . $identifier;
        }
        return $identifier;
    }

    private function slugify(string $value, string $separator): string
    {
        $value = str_replace(['ä', 'ö', 'ü', 'Ä', 'Ö', 'Ü', 'ß'], ['ae', 'oe', 'ue', 'ae', 'oe', 'ue', 'ss'], $value);
        $transliterated = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        if (is_string($transliterated)) {
            $value = $transliterated;
        }
        $value = strtolower($value);
        $value = (string)preg_replace('/[^a-z0-9]+/', $separator, $value);
        return trim($value, $separator);
    }
}
