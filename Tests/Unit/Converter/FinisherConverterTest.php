<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Tests\Unit\Converter;

use BrainAppeal\Powermail2form\Converter\FinisherConverter;
use BrainAppeal\Powermail2form\Converter\MarkerReplacer;
use BrainAppeal\Powermail2form\Domain\Dto\MigrationOptions;
use BrainAppeal\Powermail2form\Tests\Unit\Fixtures\TestFactory;
use PHPUnit\Framework\TestCase;

final class FinisherConverterTest extends TestCase
{
    public function testFullPluginConfigurationProducesReceiverSenderAndRedirect(): void
    {
        $plugin = TestFactory::plugin([
            'receiver' => [
                'type' => '0',
                'name' => 'Academic Hero',
                'email' => "info@site.test\nsecond@site.test",
                'subject' => 'Anfrage von {name}',
                'body' => '<p>Neue Anfrage</p><p>{powermail_all}</p>',
                'attachment' => '1',
            ],
            'sender' => [
                'name' => 'Academic Hero',
                'email' => 'info@site.test',
                'subject' => 'Ihre Anfrage',
                'body' => '<p>Hallo {name},</p>{powermail_all}',
            ],
            'thx' => ['body' => '<p>Danke</p>', 'redirect' => 't3://page?uid=370#top'],
        ]);
        $context = TestFactory::context(null, $plugin);
        $context->mapMarker('name', 'name');
        $context->mapMarker('e_mail', 'email');
        $context->senderEmailIdentifier = 'email';
        $context->senderNameIdentifier = 'name';
        $context->senderNameIdentifiers = ['name'];

        $finishers = (new FinisherConverter(new MarkerReplacer()))->convert($context);

        self::assertSame(['EmailToReceiver', 'EmailToSender', 'Redirect'], array_column($finishers, 'identifier'));
        self::assertSame([
            'subject' => 'Anfrage von {name}',
            'recipients' => ['info@site.test' => 'Academic Hero', 'second@site.test' => 'Academic Hero'],
            'senderAddress' => 'noreply@site.test',
            'senderName' => 'Site',
            'replyToRecipients' => ['{email}' => '{name}'],
            'addHtmlPart' => true,
            'attachUploads' => true,
            'message' => '<p>Neue Anfrage</p><p>{formValues}</p>',
        ], $finishers[0]['options']);
        self::assertSame([
            'subject' => 'Ihre Anfrage',
            'recipients' => ['{email}' => '{name}'],
            'senderAddress' => 'info@site.test',
            'senderName' => 'Academic Hero',
            'addHtmlPart' => true,
            'attachUploads' => false,
            'message' => '<p>Hallo {name},</p>{formValues}',
        ], $finishers[1]['options']);
        self::assertSame(['pageUid' => '370', 'additionalParameters' => '', 'fragment' => 'top'], $finishers[2]['options']);
        self::assertStringContainsString('Thank you text is not shown', implode("\n", $context->getWarnings()));
    }

    public function testDefaultBodyIsOmittedAndThankYouBecomesConfirmation(): void
    {
        $plugin = TestFactory::plugin([
            'receiver' => ['email' => 'info@site.test', 'subject' => 'Kontakt', 'body' => '{powermail_all}'],
            'thx' => ['body' => '<p>Vielen Dank, {name}!</p>'],
        ]);
        $context = TestFactory::context(null, $plugin);
        $context->mapMarker('name', 'name');

        $finishers = (new FinisherConverter(new MarkerReplacer()))->convert($context);

        self::assertSame(['EmailToReceiver', 'Confirmation'], array_column($finishers, 'identifier'));
        self::assertArrayNotHasKey('message', $finishers[0]['options']);
        self::assertArrayNotHasKey('replyToRecipients', array_filter($finishers[0]['options']));
        self::assertSame('<p>Vielen Dank, {name}!</p>', $finishers[1]['options']['message']);
    }

    public function testSenderMailWithoutSenderEmailFieldIsSkipped(): void
    {
        $plugin = TestFactory::plugin([
            'receiver' => ['email' => 'info@site.test', 'subject' => 'Kontakt'],
            'sender' => ['subject' => 'Danke', 'body' => 'Danke'],
        ]);
        $context = TestFactory::context(null, $plugin);

        $finishers = (new FinisherConverter(new MarkerReplacer()))->convert($context);

        self::assertSame(['EmailToReceiver'], array_column($finishers, 'identifier'));
        self::assertStringContainsString('sender email', implode("\n", $context->getWarnings()));
    }

    public function testOptinBecomesFirstFinisherWhenADoubleOptInFinisherIsAvailable(): void
    {
        $plugin = TestFactory::plugin([
            'main' => ['optin' => '1'],
            'receiver' => ['email' => 'team@site.test', 'subject' => 'Anmeldung'],
            'sender' => ['email' => 'newsletter@site.test', 'name' => 'Newsletter'],
        ]);
        $options = new MigrationOptions(senderAddress: 'noreply@site.test', senderName: 'Site', doubleOptInFinisher: 'DoubleOptIn', doubleOptInSubject: 'Bitte bestätigen', resultsFinisher: 'FormToDatabase');
        $context = TestFactory::context(null, $plugin, $options);
        $context->senderEmailIdentifier = 'e_mail';
        $context->senderNameIdentifiers = ['vorname'];

        $finishers = (new FinisherConverter(new MarkerReplacer()))->convert($context);

        // submissions are stored after the confirmation and before the mails are sent
        self::assertSame(['DoubleOptIn', 'FormToDatabase', 'EmailToReceiver'], array_column($finishers, 'identifier'));
        self::assertSame(['identifier' => 'FormToDatabase'], $finishers[1]);
        self::assertSame(
            ['recipientAddress' => '{e_mail}', 'recipientName' => '{vorname}', 'subject' => 'Bitte bestätigen', 'senderAddress' => 'newsletter@site.test', 'senderName' => 'Newsletter'],
            $finishers[0]['options'],
        );
    }

    public function testUnsupportedReceiverTypeAndOptinProduceWarnings(): void
    {
        $plugin = TestFactory::plugin([
            'main' => ['optin' => '1'],
            'receiver' => ['type' => '2', 'predefinedemail' => 'sales', 'subject' => 'x'],
        ]);
        $context = TestFactory::context(null, $plugin);

        $finishers = (new FinisherConverter(new MarkerReplacer()))->convert($context);

        self::assertSame([], $finishers);
        $warnings = implode("\n", $context->getWarnings());
        self::assertStringContainsString('predefined receivers "sales"', $warnings);
        self::assertStringContainsString('Double opt-in', $warnings);
    }

    public function testMissingSenderAddressFallsBackWithWarning(): void
    {
        $plugin = TestFactory::plugin(['receiver' => ['email' => 'info@site.test', 'subject' => 'x']]);
        $context = TestFactory::context(null, $plugin, new MigrationOptions());

        $finishers = (new FinisherConverter(new MarkerReplacer()))->convert($context);

        self::assertSame('noreply@example.com', $finishers[0]['options']['senderAddress']);
        self::assertStringContainsString('--sender-address', implode("\n", $context->getWarnings()));
    }

    public function testDefaultReceiverIsUsedForPluginsWithoutReceiver(): void
    {
        $plugin = TestFactory::plugin(['receiver' => ['email' => '', 'name' => 'Team', 'subject' => 'x']]);
        $context = TestFactory::context(null, $plugin, new MigrationOptions(senderAddress: 'noreply@site.test', defaultReceivers: ['default@site.test']));

        $finishers = (new FinisherConverter(new MarkerReplacer()))->convert($context);

        self::assertSame(['default@site.test' => 'Team'], $finishers[0]['options']['recipients']);
        self::assertStringContainsString('default receiver', implode("\n", $context->getWarnings()));
    }

    public function testSeveralSenderNameFieldsAreJoined(): void
    {
        $plugin = TestFactory::plugin(['receiver' => ['email' => 'a@b.test', 'subject' => 'x'], 'sender' => ['subject' => 'Danke', 'email' => 'a@b.test']]);
        $context = TestFactory::context(null, $plugin);
        $context->mapMarker('email', 'email');
        $context->senderEmailIdentifier = 'email';
        $context->senderNameIdentifiers = ['vorname', 'nachname'];

        $finishers = (new FinisherConverter(new MarkerReplacer()))->convert($context);

        self::assertSame(['{email}' => '{vorname} {nachname}'], $finishers[0]['options']['replyToRecipients']);
        self::assertSame(['{email}' => '{vorname} {nachname}'], $finishers[1]['options']['recipients']);
    }

    public function testPlaceholderRecipientsAreAccepted(): void
    {
        $plugin = TestFactory::plugin(['receiver' => ['email' => '{e_mail}, invalid', 'subject' => 'x']]);
        $context = TestFactory::context(null, $plugin);
        $context->mapMarker('e_mail', 'email');

        $finishers = (new FinisherConverter(new MarkerReplacer()))->convert($context);

        self::assertSame(['{email}' => ''], $finishers[0]['options']['recipients']);
        self::assertStringContainsString('"invalid" is not a valid email address', implode("\n", $context->getWarnings()));
    }
}
