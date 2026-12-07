<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Tests\Unit\Converter;

use BrainAppeal\Powermail2form\Converter\OptionsParser;
use PHPUnit\Framework\TestCase;

final class OptionsParserTest extends TestCase
{
    public function testParsesLabelValueAndSelectedFlag(): void
    {
        $options = (new OptionsParser())->parse("Bitte wählen|\nMannheim|MA|*\nRemote\n\n");

        self::assertSame([
            ['label' => 'Bitte wählen', 'value' => '', 'selected' => false, 'explicitValue' => true],
            ['label' => 'Mannheim', 'value' => 'MA', 'selected' => true, 'explicitValue' => true],
            ['label' => 'Remote', 'value' => 'Remote', 'selected' => false, 'explicitValue' => false],
        ], $options);
    }

    public function testAcceptsPowermailLineSeparatorToken(): void
    {
        $options = (new OptionsParser())->parse('A[\n]B');

        self::assertSame(['A', 'B'], array_column($options, 'value'));
    }

    public function testEmptySettingsProduceNoOptions(): void
    {
        self::assertSame([], (new OptionsParser())->parse(''));
    }
}
