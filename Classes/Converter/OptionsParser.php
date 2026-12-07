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
 * Parses the powermail "settings" field of select, radio and check fields.
 *
 * Format (one option per line): label|value|*
 *  - value is optional (defaults to the label)
 *  - a trailing "*" marks the option as preselected
 *  - "[\n]" is accepted as line separator (powermail compatibility)
 */
final class OptionsParser
{
    /**
     * @return list<array{label: string, value: string, selected: bool, explicitValue: bool}>
     */
    public function parse(string $settings): array
    {
        $settings = str_replace(['[\n]', "\r\n", "\r"], "\n", $settings);
        $options = [];
        foreach (explode("\n", $settings) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line));
            $label = $parts[0];
            $explicitValue = array_key_exists(1, $parts);
            $value = $explicitValue ? $parts[1] : $label;
            $options[] = [
                'label' => $label,
                'value' => $value,
                'selected' => ($parts[2] ?? '') === '*',
                'explicitValue' => $explicitValue,
            ];
        }
        return $options;
    }
}
