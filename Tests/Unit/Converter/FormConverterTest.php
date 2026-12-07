<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Tests\Unit\Converter;

use BrainAppeal\Powermail2form\Domain\Dto\MigrationOptions;
use BrainAppeal\Powermail2form\Tests\Unit\Fixtures\TestFactory;
use PHPUnit\Framework\TestCase;

final class FormConverterTest extends TestCase
{
    private function options(): MigrationOptions
    {
        return new MigrationOptions(senderAddress: 'noreply@site.test', senderName: 'Site', summaryPageLabel: 'Zusammenfassung');
    }

    public function testSinglePageFormWithPluginIsConvertedCompletely(): void
    {
        $form = TestFactory::form([
            TestFactory::page([
                TestFactory::field(['title' => 'Name', 'marker' => 'name', 'mandatory' => 1, 'sender_name' => 1]),
                TestFactory::field(['title' => 'E-Mail', 'marker' => 'e_mail', 'validation' => 1, 'sender_email' => 1, 'mandatory' => 1]),
                TestFactory::field(['title' => 'Nachricht', 'marker' => 'nachricht', 'type' => 'textarea']),
                TestFactory::field(['title' => 'Senden', 'type' => 'submit']),
            ], ['title' => 'Kontakt']),
        ]);
        $plugin = TestFactory::plugin([
            'receiver' => ['email' => 'info@site.test', 'subject' => 'Kontakt von {name}'],
            'sender' => ['email' => 'info@site.test', 'name' => 'Site', 'subject' => 'Danke', 'body' => '<p>Hallo {name}</p>'],
        ]);

        $result = TestFactory::formConverter()->convert($form, $plugin, $this->options());
        $definition = $result->definition;

        self::assertSame('Form', $definition['type']);
        self::assertSame('kontakt', $definition['identifier']);
        self::assertSame('Kontakt', $definition['label']);
        self::assertSame('standard', $definition['prototypeName']);
        self::assertSame(['submitButtonLabel' => 'Senden'], $definition['renderingOptions']);
        self::assertCount(1, $definition['renderables']);
        self::assertSame('page-1', $definition['renderables'][0]['identifier']);
        self::assertSame('Kontakt', $definition['renderables'][0]['label']);
        self::assertSame(['name', 'e_mail', 'nachricht'], array_column($definition['renderables'][0]['renderables'], 'identifier'));
        self::assertSame(['Text', 'Email', 'Textarea'], array_column($definition['renderables'][0]['renderables'], 'type'));
        self::assertSame(['EmailToReceiver', 'EmailToSender'], array_column($definition['finishers'], 'identifier'));
        self::assertSame(['{e_mail}' => '{name}'], $definition['finishers'][1]['options']['recipients']);
        self::assertSame([], $result->warnings);
    }

    public function testMultiplePagesWithoutMoreStepsBecomeFieldsets(): void
    {
        $form = TestFactory::form([
            TestFactory::page([TestFactory::field()], ['title' => 'Person', 'css' => 'nolabel']),
            TestFactory::page([TestFactory::field()], ['title' => 'Adresse']),
        ]);

        $definition = TestFactory::formConverter()->convert($form, TestFactory::plugin(['receiver' => ['email' => 'a@b.test', 'subject' => 'x']]), $this->options())->definition;

        self::assertCount(1, $definition['renderables']);
        self::assertArrayNotHasKey('renderingOptions', $definition['renderables'][0]);
        $fieldsets = $definition['renderables'][0]['renderables'];
        self::assertSame(['Fieldset', 'Fieldset'], array_column($fieldsets, 'type'));
        self::assertSame(['Person', 'Adresse'], array_column($fieldsets, 'label'));
        self::assertSame('nolabel', $fieldsets[0]['properties']['cssClass']);
        self::assertArrayNotHasKey('properties', $fieldsets[1]);
    }

    public function testFormAndPageCssAndAutocompleteBecomeRenderingOptionsAndProperties(): void
    {
        $form = TestFactory::form(
            [TestFactory::page([TestFactory::field()], ['title' => 'Kontakt', 'css' => 'nolabel'])],
            ['css' => 'nolabel', 'autocomplete_token' => 'off']
        );

        $definition = TestFactory::formConverter()->convert($form, TestFactory::plugin(['receiver' => ['email' => 'a@b.test', 'subject' => 'x']]), $this->options())->definition;

        self::assertSame(['cssClass' => 'nolabel', 'fluidAdditionalAttributes' => ['autocomplete' => 'off']], $definition['renderingOptions']);
        self::assertSame('nolabel', $definition['renderables'][0]['renderingOptions']['cssClass']);
    }

    public function testMoreStepsAndConfirmationProducePagesAndSummaryPage(): void
    {
        $form = TestFactory::form([
            TestFactory::page([TestFactory::field()], ['title' => 'Schritt 1']),
            TestFactory::page([TestFactory::field()], ['title' => 'Schritt 2']),
            TestFactory::page([TestFactory::field()], ['hidden' => 1]),
        ]);
        $plugin = TestFactory::plugin(['main' => ['moresteps' => '1', 'confirmation' => '1'], 'receiver' => ['email' => 'a@b.test', 'subject' => 'x']]);

        $result = TestFactory::formConverter()->convert($form, $plugin, $this->options());

        self::assertSame(['Page', 'Page', 'SummaryPage'], array_column($result->definition['renderables'], 'type'));
        self::assertSame(['page-1', 'page-2', 'summarypage'], array_column($result->definition['renderables'], 'identifier'));
        self::assertSame('Zusammenfassung', $result->definition['renderables'][2]['label']);
        self::assertStringContainsString('is hidden and was skipped', implode("\n", $result->warnings));
    }

    public function testFormWithoutPluginHasNoFinishersAndWarns(): void
    {
        $form = TestFactory::form([TestFactory::page([TestFactory::field(['hidden' => 1])])]);

        $result = TestFactory::formConverter()->convert($form, null, $this->options());

        self::assertSame([], $result->definition['finishers']);
        self::assertSame([], $result->definition['renderables'][0]['renderables']);
        self::assertStringContainsString('No powermail plugin references this form', implode("\n", $result->warnings));
        self::assertStringContainsString('is hidden and was skipped', implode("\n", $result->warnings));
    }

    public function testTranslatedRecordsProduceWarning(): void
    {
        $form = TestFactory::form([
            TestFactory::page([
                \BrainAppeal\Powermail2form\Domain\Dto\PowermailField::fromRow(['uid' => 999, 'title' => 'Name', 'type' => 'input', 'marker' => 'name'], [1 => ['uid' => 1000, 'title' => 'Name (en)']]),
            ]),
        ]);

        $result = TestFactory::formConverter()->convert($form, null, $this->options());

        self::assertStringContainsString('localized records', implode("\n", $result->warnings));
    }
}
