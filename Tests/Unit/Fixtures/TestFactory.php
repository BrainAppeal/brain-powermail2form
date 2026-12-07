<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Tests\Unit\Fixtures;

use BrainAppeal\Powermail2form\Converter\AutocompleteConverter;
use BrainAppeal\Powermail2form\Converter\ConversionContext;
use BrainAppeal\Powermail2form\Converter\Field\CheckFieldConverter;
use BrainAppeal\Powermail2form\Converter\Field\ContentElementFieldConverter;
use BrainAppeal\Powermail2form\Converter\Field\CountryFieldConverter;
use BrainAppeal\Powermail2form\Converter\Field\DateFieldConverter;
use BrainAppeal\Powermail2form\Converter\Field\FieldConverterRegistry;
use BrainAppeal\Powermail2form\Converter\Field\FileUploadFieldConverter;
use BrainAppeal\Powermail2form\Converter\Field\HiddenFieldConverter;
use BrainAppeal\Powermail2form\Converter\Field\InputFieldConverter;
use BrainAppeal\Powermail2form\Converter\Field\PasswordFieldConverter;
use BrainAppeal\Powermail2form\Converter\Field\RadioFieldConverter;
use BrainAppeal\Powermail2form\Converter\Field\SelectFieldConverter;
use BrainAppeal\Powermail2form\Converter\Field\StaticTextFieldConverter;
use BrainAppeal\Powermail2form\Converter\Field\SubmitFieldConverter;
use BrainAppeal\Powermail2form\Converter\Field\TextareaFieldConverter;
use BrainAppeal\Powermail2form\Converter\Field\UnsupportedFieldConverter;
use BrainAppeal\Powermail2form\Converter\FinisherConverter;
use BrainAppeal\Powermail2form\Converter\FormConverter;
use BrainAppeal\Powermail2form\Converter\IdentifierBuilder;
use BrainAppeal\Powermail2form\Converter\MarkerReplacer;
use BrainAppeal\Powermail2form\Converter\OptionsParser;
use BrainAppeal\Powermail2form\Converter\PrototypeDefaultsProviderInterface;
use BrainAppeal\Powermail2form\Converter\ValidationConverter;
use BrainAppeal\Powermail2form\Domain\Dto\MigrationOptions;
use BrainAppeal\Powermail2form\Domain\Dto\PluginConfiguration;
use BrainAppeal\Powermail2form\Domain\Dto\PowermailField;
use BrainAppeal\Powermail2form\Domain\Dto\PowermailForm;
use BrainAppeal\Powermail2form\Domain\Dto\PowermailPage;
use Psr\EventDispatcher\EventDispatcherInterface;

final class TestFactory
{
    /**
     * @param array<string, mixed> $overrides
     */
    public static function field(array $overrides = []): PowermailField
    {
        static $uid = 100;
        $uid++;
        return PowermailField::fromRow(array_replace([
            'uid' => $uid,
            'title' => 'Field ' . $uid,
            'type' => 'input',
            'marker' => 'field' . $uid,
        ], $overrides));
    }

    /**
     * @param list<PowermailField> $fields
     * @param array<string, mixed> $overrides
     */
    public static function page(array $fields, array $overrides = []): PowermailPage
    {
        static $uid = 10;
        $uid++;
        return PowermailPage::fromRow(array_replace(['uid' => $uid, 'title' => 'Page ' . $uid], $overrides), $fields);
    }

    /**
     * @param list<PowermailPage> $pages
     * @param array<string, mixed> $overrides
     */
    public static function form(array $pages, array $overrides = []): PowermailForm
    {
        return PowermailForm::fromRow(array_replace(['uid' => 1, 'pid' => 5, 'title' => 'Kontakt'], $overrides), $pages);
    }

    /**
     * @param array<string, mixed> $flexForm settings.flexform.* values, e.g. ['main' => ['form' => '1'], 'receiver' => [...]]
     * @param array<string, mixed> $row
     */
    public static function plugin(array $flexForm = [], array $row = []): PluginConfiguration
    {
        return PluginConfiguration::fromRow(
            array_replace(['uid' => 50, 'pid' => 7, 'header' => 'Kontaktformular'], $row),
            ['settings' => ['flexform' => array_replace_recursive(['main' => ['form' => '1']], $flexForm)]]
        );
    }

    public static function context(?PowermailForm $form = null, ?PluginConfiguration $plugin = null, ?MigrationOptions $options = null): ConversionContext
    {
        return new ConversionContext($form ?? self::form([]), $plugin, $options ?? new MigrationOptions(senderAddress: 'noreply@site.test', senderName: 'Site'));
    }

    public static function prototypeDefaults(): PrototypeDefaultsProviderInterface
    {
        return new class () implements PrototypeDefaultsProviderInterface {
            public function getFinisherFormEngineElements(string $finisherIdentifier): ?array
            {
                return null;
            }

            public function hasFinisher(string $finisherIdentifier): bool
            {
                return false;
            }
        };
    }

    public static function registry(): FieldConverterRegistry
    {
        $dependencies = [new IdentifierBuilder(), new ValidationConverter(), new OptionsParser(), new AutocompleteConverter()];
        return new FieldConverterRegistry([
            new InputFieldConverter(...$dependencies),
            new TextareaFieldConverter(...$dependencies),
            new SelectFieldConverter(...$dependencies),
            new RadioFieldConverter(...$dependencies),
            new CheckFieldConverter(...$dependencies),
            new StaticTextFieldConverter(...$dependencies),
            new ContentElementFieldConverter(...$dependencies),
            new PasswordFieldConverter(...$dependencies),
            new FileUploadFieldConverter(...$dependencies),
            new HiddenFieldConverter(...$dependencies),
            new DateFieldConverter(...$dependencies),
            new CountryFieldConverter(...$dependencies),
            new SubmitFieldConverter(...$dependencies),
            new UnsupportedFieldConverter(...$dependencies),
        ]);
    }

    public static function formConverter(): FormConverter
    {
        $dispatcher = new class () implements EventDispatcherInterface {
            public function dispatch(object $event): object
            {
                return $event;
            }
        };
        return new FormConverter(self::registry(), new FinisherConverter(new MarkerReplacer()), new IdentifierBuilder(), $dispatcher);
    }
}
