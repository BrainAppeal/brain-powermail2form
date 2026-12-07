<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Tests\Unit\Converter;

use BrainAppeal\Powermail2form\Converter\ValidationConverter;
use BrainAppeal\Powermail2form\Tests\Unit\Fixtures\TestFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValidationConverterTest extends TestCase
{
    /**
     * @return iterable<string, array{int, string, string, list<array<string, mixed>>}>
     */
    public static function validationProvider(): iterable
    {
        yield 'email changes type' => [1, '', 'Email', [['identifier' => 'EmailAddress']]];
        yield 'url changes type' => [2, '', 'Url', [['identifier' => 'RegularExpression', 'options' => ['regularExpression' => '/^https?:\/\/[^\s]+$/']]]];
        yield 'phone changes type' => [3, '', 'Telephone', [['identifier' => 'RegularExpression', 'options' => ['regularExpression' => '/^\+?[0-9 ()\/\-.]{3,}$/']]]];
        yield 'numbers changes type' => [4, '', 'Number', [['identifier' => 'Number']]];
        yield 'letters keeps type' => [5, '', 'Text', [['identifier' => 'RegularExpression', 'options' => ['regularExpression' => '/^[\p{L}\s\-]*$/u']]]];
        yield 'min number' => [6, '3', 'Text', [['identifier' => 'NumberRange', 'options' => ['minimum' => 3]]]];
        yield 'max number' => [7, '9.5', 'Text', [['identifier' => 'NumberRange', 'options' => ['maximum' => 9.5]]]];
        yield 'range' => [8, '1,10', 'Text', [['identifier' => 'NumberRange', 'options' => ['minimum' => 1, 'maximum' => 10]]]];
        yield 'length' => [9, '2, 8', 'Text', [['identifier' => 'StringLength', 'options' => ['minimum' => 2, 'maximum' => 8]]]];
        yield 'length single maximum with text' => [9, '2000 Zeichen', 'Text', [['identifier' => 'StringLength', 'options' => ['minimum' => 1, 'maximum' => 2000]]]];
        yield 'pattern without delimiters' => [10, '^[a-z]+$', 'Text', [['identifier' => 'RegularExpression', 'options' => ['regularExpression' => '~^[a-z]+$~']]]];
        yield 'pattern with delimiters' => [10, '/^[a-z]+$/i', 'Text', [['identifier' => 'RegularExpression', 'options' => ['regularExpression' => '/^[a-z]+$/i']]]];
    }

    /**
     * @param list<array<string, mixed>> $expectedValidators
     */
    #[DataProvider('validationProvider')]
    public function testValidationMapping(int $validation, string $configuration, string $expectedType, array $expectedValidators): void
    {
        $field = TestFactory::field(['validation' => $validation, 'validation_configuration' => $configuration]);
        $context = TestFactory::context();

        $element = (new ValidationConverter())->applyValidation($field, ['type' => 'Text'], $context);

        self::assertSame($expectedType, $element['type']);
        self::assertSame($expectedValidators, $element['validators']);
        self::assertSame([], $context->getWarnings());
    }

    public function testTypeIsNotChangedForNonTextElements(): void
    {
        $field = TestFactory::field(['validation' => 1]);

        $element = (new ValidationConverter())->applyValidation($field, ['type' => 'Textarea'], TestFactory::context());

        self::assertSame('Textarea', $element['type']);
        self::assertSame([['identifier' => 'EmailAddress']], $element['validators']);
    }

    public function testInvalidRangeProducesWarning(): void
    {
        $field = TestFactory::field(['validation' => 8, 'validation_configuration' => 'abc']);
        $context = TestFactory::context();

        $element = (new ValidationConverter())->applyValidation($field, ['type' => 'Text'], $context);

        self::assertArrayNotHasKey('validators', $element);
        self::assertCount(1, $context->getWarnings());
    }

    public function testMandatoryAddsNotEmptyAndCustomMessage(): void
    {
        $field = TestFactory::field(['mandatory' => 1, 'mandatory_text' => 'Pflichtfeld!']);

        $element = (new ValidationConverter())->applyMandatory($field, ['type' => 'Text']);

        self::assertSame([['identifier' => 'NotEmpty']], $element['validators']);
        self::assertSame('required', $element['properties']['fluidAdditionalAttributes']['required']);
        self::assertSame('Pflichtfeld!', $element['properties']['validationErrorMessages'][0]['message']);
        self::assertCount(3, $element['properties']['validationErrorMessages']);
    }
}
