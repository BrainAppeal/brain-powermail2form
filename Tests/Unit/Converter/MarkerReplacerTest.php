<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Tests\Unit\Converter;

use BrainAppeal\Powermail2form\Converter\MarkerReplacer;
use BrainAppeal\Powermail2form\Tests\Unit\Fixtures\TestFactory;
use PHPUnit\Framework\TestCase;

final class MarkerReplacerTest extends TestCase
{
    public function testReplacesPowermailAllAndKnownMarkers(): void
    {
        $context = TestFactory::context();
        $context->mapMarker('e_mail', 'email');

        $result = (new MarkerReplacer())->replace('<p>Hallo {e_mail}</p>{powermail_all}', $context);

        self::assertSame('<p>Hallo {email}</p>{formValues}', $result);
        self::assertSame([], $context->getWarnings());
    }

    public function testUnknownMarkerIsKeptWithWarning(): void
    {
        $context = TestFactory::context();

        $result = (new MarkerReplacer())->replace('{unknown}', $context, true, 'subject');

        self::assertSame('{unknown}', $result);
        self::assertStringContainsString('unknown placeholder {unknown}', $context->getWarnings()[0]);
    }

    public function testPowermailAllIsRemovedWhereFormValuesAreNotSupported(): void
    {
        $context = TestFactory::context();

        $result = (new MarkerReplacer())->replace('Danke {powermail_all}', $context, false, 'thank you text');

        self::assertSame('Danke ', $result);
        self::assertCount(1, $context->getWarnings());
    }
}
