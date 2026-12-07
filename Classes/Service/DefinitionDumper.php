<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Service;

use Symfony\Component\Yaml\Yaml;

/**
 * Writes form definitions as *.form.yaml files, e.g. for reviewing a dry run.
 */
final class DefinitionDumper
{
    /**
     * @param array<string, mixed> $definition
     * @return string Written file path
     */
    public function dump(array $definition, string $directory, string $fileName): string
    {
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException(sprintf('Could not create dump directory "%s".', $directory), 1764000002);
        }
        $path = rtrim($directory, '/') . '/' . $fileName . '.form.yaml';
        $yaml = Yaml::dump($definition, 99, 2, Yaml::DUMP_MULTI_LINE_LITERAL_BLOCK);
        if (file_put_contents($path, $yaml) === false) {
            throw new \RuntimeException(sprintf('Could not write "%s".', $path), 1764000003);
        }
        return $path;
    }
}
