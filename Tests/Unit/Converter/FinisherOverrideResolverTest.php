<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Tests\Unit\Converter;

use BrainAppeal\Powermail2form\Converter\FinisherOverrideResolver;
use BrainAppeal\Powermail2form\Tests\Unit\Fixtures\TestFactory;
use PHPUnit\Framework\TestCase;

final class FinisherOverrideResolverTest extends TestCase
{
    /**
     * @return list<array<string, mixed>>
     */
    private function finishers(string $subject = 'Kontakt', string $recipient = 'a@site.test', ?string $message = null, bool $attachUploads = false): array
    {
        $options = [
            'subject' => $subject,
            'recipients' => [$recipient => 'Team'],
            'senderAddress' => 'noreply@site.test',
            'attachUploads' => $attachUploads,
        ];
        if ($message !== null) {
            $options['message'] = $message;
        }
        return [
            ['identifier' => 'EmailToReceiver', 'options' => $options],
            ['identifier' => 'Redirect', 'options' => ['pageUid' => '10', 'additionalParameters' => '', 'fragment' => '']],
        ];
    }

    public function testIdenticalFinishersNeedNoOverrides(): void
    {
        $resolver = new FinisherOverrideResolver(TestFactory::prototypeDefaults());

        self::assertSame([], $resolver->resolve($this->finishers(), $this->finishers()));
    }

    public function testOverridableDifferencesAreResolved(): void
    {
        $resolver = new FinisherOverrideResolver(TestFactory::prototypeDefaults());

        $overrides = $resolver->resolve(
            $this->finishers('Kontakt', 'a@site.test', '<p>Hallo</p>'),
            $this->finishers('Karriere', 'jobs@site.test')
        );

        self::assertSame([
            'EmailToReceiver' => [
                'subject' => ['section' => false, 'value' => 'Karriere'],
                'recipients' => [
                    'section' => true,
                    'itemKey' => 'email',
                    'itemValue' => 'name',
                    'container' => '_arrayContainer',
                    'value' => ['jobs@site.test' => 'Team'],
                ],
                'message' => ['section' => false, 'value' => ''],
            ],
        ], $overrides);
    }

    public function testNonOverridableOptionRequiresSeparateDefinition(): void
    {
        $resolver = new FinisherOverrideResolver(TestFactory::prototypeDefaults());

        self::assertNull($resolver->resolve($this->finishers(), $this->finishers(attachUploads: true)));
    }

    public function testDifferentFinisherSetsRequireSeparateDefinition(): void
    {
        $resolver = new FinisherOverrideResolver(TestFactory::prototypeDefaults());
        $withoutRedirect = [$this->finishers()[0]];

        self::assertNull($resolver->resolve($this->finishers(), $withoutRedirect));
        self::assertNull($resolver->resolve($withoutRedirect, $this->finishers()));
    }

    public function testRemovedRecipientListCanNotBeOverridden(): void
    {
        $resolver = new FinisherOverrideResolver(TestFactory::prototypeDefaults());
        $primary = $this->finishers();
        $primary[0]['options']['replyToRecipients'] = ['{email}' => '{name}'];

        self::assertNull($resolver->resolve($primary, $this->finishers()));
    }

    public function testBooleanAndRedirectValuesBecomeStrings(): void
    {
        $resolver = new FinisherOverrideResolver(TestFactory::prototypeDefaults());
        $variant = $this->finishers();
        $variant[0]['options']['addHtmlPart'] = false;
        $variant[1]['options']['pageUid'] = '11';
        $primary = $this->finishers();
        $primary[0]['options']['addHtmlPart'] = true;

        $overrides = $resolver->resolve($primary, $variant);

        self::assertSame(['section' => false, 'value' => '0'], $overrides['EmailToReceiver']['addHtmlPart']);
        self::assertSame(['section' => false, 'value' => '11'], $overrides['Redirect']['pageUid']);
    }
}
