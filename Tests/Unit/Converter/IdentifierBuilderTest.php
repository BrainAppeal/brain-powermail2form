<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Tests\Unit\Converter;

use BrainAppeal\Powermail2form\Converter\IdentifierBuilder;
use PHPUnit\Framework\TestCase;

final class IdentifierBuilderTest extends TestCase
{
    public function testMarkerIsPreferredOverTitle(): void
    {
        self::assertSame('first_name', (new IdentifierBuilder())->buildElementIdentifier('first_name', 'Vorname'));
    }

    public function testTitleIsSlugifiedWhenMarkerIsEmpty(): void
    {
        self::assertSame('strasse_hausnummer', (new IdentifierBuilder())->buildElementIdentifier('', 'Straße / Hausnummer'));
    }

    public function testIdentifierMustStartWithLetter(): void
    {
        self::assertSame('f-123', (new IdentifierBuilder())->buildElementIdentifier('123', ''));
    }

    public function testFallbackWhenNothingUsable(): void
    {
        self::assertSame('text-7', (new IdentifierBuilder())->buildElementIdentifier('', '???', 'text-7'));
    }

    public function testFormIdentifierIsLowercaseSlug(): void
    {
        self::assertSame('campus-events-onboarding-domain-und-dns', (new IdentifierBuilder())->buildFormIdentifier('Campus Events Onboarding: Domain und DNS'));
        self::assertSame('powermail-form', (new IdentifierBuilder())->buildFormIdentifier(''));
        self::assertSame('form-2024-umfrage', (new IdentifierBuilder())->buildFormIdentifier('2024 Umfrage'));
    }
}
