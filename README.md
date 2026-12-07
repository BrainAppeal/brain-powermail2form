# brain_powermail2form – powermail → EXT:form migration

[![TYPO3 14](https://img.shields.io/badge/TYPO3-14-orange.svg)](https://get.typo3.org/version/14)
[![License: GPL v2+](https://img.shields.io/badge/License-GPL%20v2%2B-blue.svg)](LICENSE.txt)

Migrates powermail forms (`tx_powermail_domain_model_form/page/field`) and powermail plugins
(`tt_content.CType = powermail_pi1`) to TYPO3 EXT:form definitions and EXT:form plugins
(`CType = form_formframework`).

The extension reads the powermail tables directly and does **not** depend on EXT:powermail
PHP classes. It therefore works even when powermail is not installed or not compatible with
the current TYPO3 core. Form definitions are written through
`FormPersistenceManagerInterface`, so every registered EXT:form storage adapter can be used
(core database storage, file mounts, third-party adapters).

## Installation

Requirements: TYPO3 14.3, EXT:form. Target forms are written as `form_definition` records
by default (`--storage=database`).

```bash
composer require brainappeal/brain-powermail2form
```

Optional: [brain_form_plus](https://github.com/BrainAppeal/brain-form-plus) migrates the
translations of the powermail forms, the field settings (mandatory, CSS classes, autocomplete)
and double opt-in;
[form_to_database](https://github.com/liquidlight/typo3-form-to-database) stores the
submissions in the database like powermail did.

## Usage

```bash
# 1. Review: convert only, dump every definition as YAML, write a JSON report
vendor/bin/typo3 powermail2form:migrate --dry-run --dump-dir=var/powermail2form --report=var/powermail2form/report.json

# 2. Migrate everything (form definitions + plugins)
vendor/bin/typo3 powermail2form:migrate --sender-address=noreply@example.org --sender-name="Example"

# 3. Only selected powermail forms
vendor/bin/typo3 powermail2form:migrate --form=1 --form=5
```

Make a database backup first. The command switches the `CType` of the powermail plugins and
replaces their FlexForm; the powermail records themselves are not touched.

| Option | Description |
| --- | --- |
| `--form=<uid>` (repeatable) | Only migrate these powermail forms |
| `--dry-run` | Convert only, write nothing |
| `--skip-content` | Create form definitions, leave `tt_content` untouched |
| `--conflict=override\|duplicate\|first` | See "Plugins with different mail settings" (default `override`) |
| `--sender-address`, `--sender-name` | From address/name of the mail to the receiver (default: `$GLOBALS['TYPO3_CONF_VARS']['MAIL']['defaultMailFrom*']`) |
| `--default-receiver=<email>` (repeatable) | Receiver address(es) for plugins without receiver email (powermail used its TypoScript default receiver) |
| `--upload-folder` | `saveToFileMount` of file upload elements (default `1:/user_upload/`) |
| `--mime-types` | Allowed mime types of file upload elements (default `application/pdf,image/jpeg,image/png`) |
| `--optin-finisher`, `--optin-subject` | Finisher identifier for plugins with double opt-in (default `DoubleOptIn` when available, `none` drops it) and the subject of the confirmation mail (default `Please confirm your submission`) |
| `--results-finisher` | Finisher that stores the submissions, added to every form with a plugin (default `FormToDatabase` when available, i.e. [form_to_database](https://github.com/liquidlight/typo3-form-to-database) is installed; `none` adds no finisher). powermail stored every mail in the database |
| `--summary-label` | Label of the summary page created for powermail's "confirmation page" (default `Summary`) |
| `--storage`, `--storage-location` | EXT:form storage type and location (default `database`, `0`). The file based storage is deprecated since TYPO3 14.2, keep `database` |
| `--dump-dir` | Write every definition as `<identifier>.form.yaml` |
| `--report` | Write a JSON report |

The console output and the JSON report list every form with the created persistence
identifier, the migrated plugins, finisher overrides and all warnings. **Read the
warnings** – they name everything that could not be migrated 1:1.

## What is migrated

* powermail `check` fields with one option become a `Checkbox` whose label is the option text (HTML
  such as privacy links is kept); a field title shown above the box is stored as
  `properties.groupLabel` (rendered by the sitepackage, translatable with `brain_form_plus`).

### Form structure

| powermail | EXT:form |
| --- | --- |
| Form | `Form` (identifier = slugified title, label = title) |
| Pages, plugin option "more steps" enabled | one `Page` per powermail page (multi-step form) |
| Pages, "more steps" disabled (powermail default) | one `Page` with one `Fieldset` per powermail page (a single page is rendered flat) |
| Plugin option "confirmation page" | additional `SummaryPage` |
| Submit button | `renderingOptions.submitButtonLabel` |
| Field marker | element identifier (`{marker}` placeholders in mail texts keep working) |
| Form CSS class, form "autocomplete" | `renderingOptions.cssClass`, `renderingOptions.fluidAdditionalAttributes.autocomplete` |
| Page CSS class (e.g. `nolabel`) | `renderingOptions.cssClass` of the `Page` (pages have no properties) or `properties.cssClass` of the `Fieldset` |
| Field CSS class (e.g. `col-md-6`) | `properties.cssClass` (additional classes of the element wrapper, rendered by the sitepackage templates; the default classes of the element type are kept) |
| Field autocomplete token/section/type/purpose | `properties.fluidAdditionalAttributes.autocomplete` (`section-<section> <type> <purpose> <token>`, same validity rules as powermail's AutocompleteViewHelper) |
| Hidden pages/fields | skipped with warning |

### Field types

| powermail type | EXT:form element |
| --- | --- |
| `input` | `Text`; with validation Email → `Email`, URL → `Url`, Phone → `Telephone`, Numbers → `Number` |
| `textarea` | `Textarea` |
| `select` | `SingleSelect`, with "multiselect" `MultiSelect`; first option without value (or, if there is none, a placeholder of the field) → `prependOptionLabel` |
| `check` | one option → `Checkbox` (option text becomes the label), several → `MultiCheckbox` |
| `radio` | `RadioButton` |
| `text`, `html` | `StaticText` without label (powermail does not render the title of these fields) |
| `content` | `ContentElement` |
| `password` | `Password` |
| `file` | `FileUpload` (`multiple` when "multiselect" is set) |
| `hidden` | `Hidden` |
| `date` | `date` → `Date`, `datetime` → `DatePicker` with time selector, `time` → `Text` (warning) |
| `country` | `CountrySelect` |
| `submit` | no element, see above |
| `captcha`, `reset`, `location`, `typoscript`, custom types | skipped with warning |

Mandatory fields get a `NotEmpty` validator (custom "mandatory text" becomes
`validationErrorMessages`). Placeholder, description and prefill value are mapped to
`fluidAdditionalAttributes.placeholder`, `elementDescription` and `defaultValue`.

powermail validation 1–10 is mapped to `EmailAddress`, `RegularExpression` (URL, phone,
letters only, pattern), `Number`, `NumberRange` (min, max, range) and `StringLength`
(`min,max` or a single maximum, trailing text such as "2000 Zeichen" is ignored).

### Mail settings (plugin FlexForm → finishers)

powermail keeps the mail configuration in the plugin, EXT:form in the form definition.
The plugin settings are converted into finishers:

| powermail plugin | EXT:form finisher |
| --- | --- |
| Receiver: email list, name, subject, body, attachment | `EmailToReceiver` (`recipients`, `subject`, `message`, `attachUploads`); reply-to = the field flagged as "sender email", name = all fields flagged as "sender name" joined with a space |
| Sender: email, name, subject, body, attachment | `EmailToSender` to the field flagged as "sender email" |
| Double opt-in | `DoubleOptIn` as first finisher (recipient = the field flagged as "sender email", sender = the sender of the mail to the user) if the finisher is available, i.e. EXT:brain_form_plus is installed; otherwise dropped with a warning. The mail text of powermail comes from its template and is not migrated: the finisher uses its default texts |
| Mails stored in the database | `FormToDatabase` (EXT:form_to_database) if the finisher is available, after the double opt-in; the stored powermail mails themselves are not migrated |
| Thank you page: redirect (`t3://page?uid=…`) | `Redirect` |
| Thank you page: text (no redirect) | `Confirmation` |

`{powermail_all}` becomes `{formValues}`, field markers become element identifiers. The
"From" address of the mail to the receiver is the configured default sender
(`--sender-address`), the user's address is set as reply-to (powermail used the user's
address as sender, which breaks DMARC/SPF).

Not migrated (warning): receiver types "frontend user group", "predefined receivers",
"backend user group"; double opt-in without EXT:brain_form_plus; prefill from frontend user properties; options
generated from TypoScript; stored mails (`tx_powermail_domain_model_mail`).

### Plugins with different mail settings

Several powermail plugins usually share one form but have different receivers, subjects
or texts. EXT:form keeps finishers in the form definition, so the migration handles this
as follows (`--conflict`):

* `override` (default): one form definition using the most common mail configuration.
  Plugins with other settings get FlexForm **finisher overrides** ("Override finisher
  settings" of the EXT:form plugin) for every differing option that EXT:form exposes in
  the plugin (subject, recipients, message, sender, redirect page, confirmation text, …).
  Differences that cannot be expressed as overrides (e.g. redirect instead of
  confirmation text, attachment flag) result in an additional form definition
  (`<identifier>-2`, …).
* `duplicate`: one form definition per distinct mail configuration.
* `first`: one form definition with the most common configuration for all plugins.

### Translations

EXT:form has no record based translations. Localized powermail records are **not**
migrated (a warning is reported per form). The raw localized rows are available on the DTOs
(`PowermailForm::$translations`, `PowermailPage::$translations`, `PowermailField::$translations`)
and are passed with `AfterFormMigratedEvent`, so an extension providing translated form
storage can hook in (see `suggest` in `composer.json`).

## Extending

* **Custom field types**: implement `FieldConverterInterface` (or extend
  `AbstractFieldConverter`). Implementations are registered automatically via the tag
  `brain_powermail2form.field_converter`.
* `AfterFormDefinitionConvertedEvent`: modify the generated definition before it is saved.
* `AfterFormMigratedEvent`: react after a definition was persisted (persistence identifier,
  definition, migrated plugin uids, powermail DTOs incl. translations).

## Core compatibility

The migration relies on APIs of EXT:form and the core that are marked `@internal`
(`FormPersistenceManagerInterface`, `ConfigurationService::getPrototypeConfiguration()`,
`FlexFormTools::flexArray2Xml()`, the FlexForm sheet identifier algorithm of the form plugin).
They may change in any TYPO3 release. After a core update run the migration with `--dry-run`
and compare the dumped definitions (`--dump-dir`) before migrating for real.

## Development

Run from the root of a TYPO3 project that has the extension in `packages/brain_powermail2form`:

```bash
vendor/bin/phpunit -c packages/brain_powermail2form/phpunit.xml
vendor/bin/phpstan analyse -c .phpstan.neon packages/brain_powermail2form
```

## License

brain_powermail2form is free software, licensed under the GNU General Public License, version 2
or (at your option) any later version. See [LICENSE.txt](LICENSE.txt).

Developed by [Brain Appeal GmbH](https://www.brain-appeal.com). Bug reports and pull requests
are welcome in the [issue tracker](https://github.com/BrainAppeal/brain-powermail2form/issues).
