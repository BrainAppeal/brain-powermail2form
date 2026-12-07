<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Tests\Unit\Converter\Field;

use BrainAppeal\Powermail2form\Tests\Unit\Fixtures\TestFactory;
use PHPUnit\Framework\TestCase;

final class FieldConvertersTest extends TestCase
{
    public function testInputBecomesTextWithPlaceholderDescriptionDefaultAndCss(): void
    {
        $field = TestFactory::field([
            'title' => 'Telefon',
            'marker' => 'telefon',
            'placeholder' => '+49 ...',
            'description' => 'Optional',
            'prefill_value' => '0621',
            'css' => 'col-md-6',
        ]);
        $context = TestFactory::context();

        $element = TestFactory::registry()->convert($field, $context);

        self::assertSame([
            'identifier' => 'telefon',
            'type' => 'Text',
            'label' => 'Telefon',
            'defaultValue' => '0621',
            'properties' => [
                'fluidAdditionalAttributes' => ['placeholder' => '+49 ...'],
                'elementDescription' => 'Optional',
                'cssClass' => 'col-md-6',
            ],
        ], $element);
        self::assertSame('telefon', $context->getIdentifierForMarker('telefon'));
    }

    public function testAutocompleteColumnsBecomeAttribute(): void
    {
        $registry = TestFactory::registry();
        $context = TestFactory::context();

        $phone = $registry->convert(TestFactory::field(['autocomplete_token' => 'tel', 'autocomplete_section' => 'privat', 'autocomplete_type' => 'billing', 'autocomplete_purpose' => 'home']), $context);
        $name = $registry->convert(TestFactory::field(['autocomplete_token' => 'given-name', 'autocomplete_purpose' => 'home']), $context);
        $off = $registry->convert(TestFactory::field(['autocomplete_token' => 'off', 'autocomplete_section' => 'x']), $context);
        $select = $registry->convert(TestFactory::field(['type' => 'select', 'settings' => "A\nB", 'autocomplete_token' => 'given-name']), $context);
        $hidden = $registry->convert(TestFactory::field(['type' => 'hidden', 'autocomplete_token' => 'email']), $context);
        $none = $registry->convert(TestFactory::field(), $context);

        self::assertSame('section-privat billing home tel', $phone['properties']['fluidAdditionalAttributes']['autocomplete']);
        self::assertSame('given-name', $name['properties']['fluidAdditionalAttributes']['autocomplete']);
        self::assertSame('off', $off['properties']['fluidAdditionalAttributes']['autocomplete']);
        self::assertArrayNotHasKey('fluidAdditionalAttributes', $select['properties'], 'given-name is not allowed for selects');
        self::assertSame('email', $hidden['properties']['fluidAdditionalAttributes']['autocomplete']);
        self::assertArrayNotHasKey('properties', $none);
    }

    public function testSenderFlagsAreRegistered(): void
    {
        $context = TestFactory::context();
        $registry = TestFactory::registry();

        $registry->convert(TestFactory::field(['marker' => 'e_mail', 'sender_email' => 1, 'validation' => 1]), $context);
        $registry->convert(TestFactory::field(['marker' => 'name', 'sender_name' => 1]), $context);
        $registry->convert(TestFactory::field(['marker' => 'nachname', 'sender_name' => 1]), $context);

        self::assertSame('e_mail', $context->senderEmailIdentifier);
        self::assertSame('name', $context->senderNameIdentifier);
        self::assertSame(['name', 'nachname'], $context->senderNameIdentifiers);
    }

    public function testDuplicateMarkersGetUniqueIdentifiers(): void
    {
        $context = TestFactory::context();
        $registry = TestFactory::registry();

        $first = $registry->convert(TestFactory::field(['marker' => 'name']), $context);
        $second = $registry->convert(TestFactory::field(['marker' => 'name']), $context);

        self::assertSame('name', $first['identifier']);
        self::assertSame('name-2', $second['identifier']);
    }

    public function testSelectWithEmptyFirstOptionUsesPrependOptionLabel(): void
    {
        $field = TestFactory::field(['type' => 'select', 'settings' => "Bitte wählen|\nA|a|*\nB|b"]);

        $element = TestFactory::registry()->convert($field, TestFactory::context());

        self::assertSame('SingleSelect', $element['type']);
        self::assertSame('Bitte wählen', $element['properties']['prependOptionLabel']);
        self::assertSame(['a' => 'A', 'b' => 'B'], $element['properties']['options']);
        self::assertSame('a', $element['defaultValue']);
    }

    public function testMultiSelectCollectsSelectedValuesAsArray(): void
    {
        $field = TestFactory::field(['type' => 'select', 'multiselect' => 1, 'settings' => "A|a|*\nB|b|*\nC"]);

        $element = TestFactory::registry()->convert($field, TestFactory::context());

        self::assertSame('MultiSelect', $element['type']);
        self::assertSame(['a', 'b'], $element['defaultValue']);
    }

    public function testSingleCheckBecomesCheckboxWithOptionLabel(): void
    {
        $field = TestFactory::field([
            'type' => 'check',
            'title' => 'Datenschutz',
            'marker' => 'privacy',
            'mandatory' => 1,
            'settings' => 'Ich habe die <a href="/datenschutz/">Datenschutzerklärung</a> gelesen|1',
            'css' => 'nolabel',
        ]);
        $context = TestFactory::context();

        $element = TestFactory::registry()->convert($field, $context);

        self::assertSame('Checkbox', $element['type']);
        self::assertSame('Ich habe die <a href="/datenschutz/">Datenschutzerklärung</a> gelesen', $element['label']);
        self::assertSame('1', $element['properties']['value']);
        self::assertSame([['identifier' => 'NotEmpty']], $element['validators']);
        self::assertSame([], $context->getWarnings());
    }

    public function testSingleCheckWithOwnTitleKeepsTitleAsGroupLabel(): void
    {
        $field = TestFactory::field([
            'type' => 'check',
            'title' => 'Rückruf vereinbaren',
            'marker' => 'rueckrufvereinbaren',
            'settings' => 'Bitte rufen Sie mich an|1',
            'css' => 'col-md-6',
        ]);
        $context = TestFactory::context();

        $element = TestFactory::registry()->convert($field, $context);

        self::assertSame('Checkbox', $element['type']);
        self::assertSame('Bitte rufen Sie mich an', $element['label']);
        self::assertSame('Rückruf vereinbaren', $element['properties']['groupLabel']);
        self::assertSame('1', $element['properties']['value']);
        self::assertSame([], $context->getWarnings());
    }

    public function testMultipleCheckOptionsBecomeMultiCheckbox(): void
    {
        $field = TestFactory::field(['type' => 'check', 'settings' => "Mannheim\nRemote|remote|*", 'css' => 'col-md-6']);

        $element = TestFactory::registry()->convert($field, TestFactory::context());

        self::assertSame('MultiCheckbox', $element['type']);
        self::assertSame(['Mannheim' => 'Mannheim', 'remote' => 'Remote'], $element['properties']['options']);
        self::assertSame(['remote'], $element['defaultValue']);
        self::assertSame('col-md-6', $element['properties']['cssClass']);
    }

    public function testRadioBecomesRadioButton(): void
    {
        $field = TestFactory::field(['type' => 'radio', 'settings' => "Ja|1\nNein|0"]);

        $element = TestFactory::registry()->convert($field, TestFactory::context());

        self::assertSame('RadioButton', $element['type']);
        self::assertSame(['1' => 'Ja', '0' => 'Nein'], $element['properties']['options']);
    }

    public function testTextAndHtmlBecomeStaticText(): void
    {
        $registry = TestFactory::registry();

        $text = $registry->convert(TestFactory::field(['type' => 'text', 'title' => 'Hinweis', 'text' => '<p>Hinweis</p>']), TestFactory::context());
        $html = $registry->convert(TestFactory::field(['type' => 'html', 'title' => 'x', 'text' => '<hr>', 'css' => 'nolabel']), TestFactory::context());

        self::assertSame('StaticText', $text['type']);
        self::assertSame('<p>Hinweis</p>', $text['properties']['text']);
        // the title of a powermail text field is never rendered
        self::assertSame('', $text['label']);
        self::assertSame('', $html['label']);
    }

    public function testSelectPlaceholderBecomesPrependOptionLabel(): void
    {
        $registry = TestFactory::registry();

        $withPlaceholder = $registry->convert(TestFactory::field(['type' => 'select', 'placeholder' => 'Anrede', 'settings' => "A|a\nB|b"]), TestFactory::context());
        $withEmptyOption = $registry->convert(TestFactory::field(['type' => 'select', 'placeholder' => 'Anrede', 'settings' => "Bitte wählen|\nA|a"]), TestFactory::context());

        self::assertSame('Anrede', $withPlaceholder['properties']['prependOptionLabel']);
        self::assertSame('Bitte wählen', $withEmptyOption['properties']['prependOptionLabel']);
    }

    public function testContentElementRequiresUid(): void
    {
        $registry = TestFactory::registry();
        $context = TestFactory::context();

        $with = $registry->convert(TestFactory::field(['type' => 'content', 'content_element' => 42]), $context);
        $without = $registry->convert(TestFactory::field(['type' => 'content']), $context);

        self::assertSame('ContentElement', $with['type']);
        self::assertSame('42', $with['properties']['contentElementUid']);
        self::assertArrayNotHasKey('label', $with);
        self::assertNull($without);
        self::assertCount(1, $context->getWarnings());
    }

    public function testFileUploadUsesOptions(): void
    {
        $field = TestFactory::field(['type' => 'file', 'multiselect' => 1, 'mandatory' => 1]);

        $element = TestFactory::registry()->convert($field, TestFactory::context());

        self::assertSame('FileUpload', $element['type']);
        self::assertSame('1:/user_upload/', $element['properties']['saveToFileMount']);
        self::assertSame(['application/pdf', 'image/jpeg', 'image/png'], $element['properties']['allowedMimeTypes']);
        self::assertTrue($element['properties']['multiple']);
        self::assertSame([['identifier' => 'NotEmpty']], $element['validators']);
    }

    public function testDateVariants(): void
    {
        $registry = TestFactory::registry();
        $context = TestFactory::context();

        $date = $registry->convert(TestFactory::field(['type' => 'date', 'datepicker_settings' => 'date']), $context);
        $dateTime = $registry->convert(TestFactory::field(['type' => 'date', 'datepicker_settings' => 'datetime']), $context);
        $time = $registry->convert(TestFactory::field(['type' => 'date', 'datepicker_settings' => 'time']), $context);

        self::assertSame('Date', $date['type']);
        self::assertSame('DatePicker', $dateTime['type']);
        self::assertTrue($dateTime['properties']['displayTimeSelector']);
        self::assertSame('Text', $time['type']);
        self::assertCount(1, $context->getWarnings());
    }

    public function testHiddenPasswordCountry(): void
    {
        $registry = TestFactory::registry();
        $context = TestFactory::context();

        self::assertSame('Hidden', $registry->convert(TestFactory::field(['type' => 'hidden', 'prefill_value' => 'x']), $context)['type']);
        self::assertSame('Password', $registry->convert(TestFactory::field(['type' => 'password']), $context)['type']);
        self::assertSame('CountrySelect', $registry->convert(TestFactory::field(['type' => 'country']), $context)['type']);
    }

    public function testSubmitSetsSubmitButtonLabel(): void
    {
        $context = TestFactory::context();

        $element = TestFactory::registry()->convert(TestFactory::field(['type' => 'submit', 'title' => 'Absenden']), $context);

        self::assertNull($element);
        self::assertSame('Absenden', $context->submitButtonLabel);
    }

    public function testUnsupportedAndUnknownTypesAreSkippedWithWarning(): void
    {
        $registry = TestFactory::registry();
        $context = TestFactory::context();

        self::assertNull($registry->convert(TestFactory::field(['type' => 'captcha']), $context));
        self::assertNull($registry->convert(TestFactory::field(['type' => 'xmlpassword']), $context));
        self::assertCount(2, $context->getWarnings());
        self::assertStringContainsString('not supported', $context->getWarnings()[1]);
    }

    public function testFrontendUserPrefillProducesWarning(): void
    {
        $context = TestFactory::context();

        TestFactory::registry()->convert(TestFactory::field(['feuser_value' => 'email']), $context);

        self::assertStringContainsString('frontend user property "email"', $context->getWarnings()[0]);
    }
}
