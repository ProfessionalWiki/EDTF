# EDTF PHP Library

[![GitHub Workflow Status](https://img.shields.io/github/actions/workflow/status/ProfessionalWiki/EDTF/ci.yml?branch=master)](https://github.com/ProfessionalWiki/EDTF/actions?query=workflow%3ACI)
[![codecov](https://codecov.io/gh/ProfessionalWiki/EDTF/branch/master/graph/badge.svg?token=GnOG3FF16Z)](https://codecov.io/gh/ProfessionalWiki/EDTF)
[![Latest Stable Version](https://poser.pugx.org/professional-wiki/edtf/v/stable)](https://packagist.org/packages/professional-wiki/edtf)
[![Download count](https://poser.pugx.org/professional-wiki/edtf/downloads)](https://packagist.org/packages/professional-wiki/edtf)
[![License](https://poser.pugx.org/professional-wiki/edtf/license)](LICENSE)

EDTF PHP is a small library for parsing, representing, and working with the
[Extended Date/Time Format] specification.

[Professional Wiki] created and maintains EDTF. The Luxembourg Ministry of Culture funded the [initial development].
This library is an open-source project, so contributions are welcome! You can also commission [software development] via Professional Wiki.

- [Usage](#usage)
  * [Parsing](#parsing)
  * [Validating](#validating)
  * [Normalizing](#normalizing)
  * [Humanizing](#humanizing)
  * [Object model](#object-model)
- [EDTF support and limits](#edtf-support-and-limits)
- [Installation](#installation)
- [Development](#development)
- [Release notes](#release-notes)

## Usage

### Parsing

```php
$parser = \EDTF\EdtfFactory::newParser();
$parsingResult = $parser->parse('1985-04-12T23:20:30');
$parsingResult->isValid(); // true
$parsingResult->getEdtfValue(); // \EDTF\EdtfValue
$parsingResult->getInput(); // '1985-04-12T23:20:30'
```

### Validating

```php
$validator = \EDTF\EdtfFactory::newValidator();
$validator->isValidEdtf('1985-04-12T23:20:30'); // true
````

### Normalizing

The parser and validator accept only what the EDTF specification defines. Normalize what people type, then validate and
store the result:

```php
$normalizer = \EDTF\EdtfFactory::newNormalizer();
$normalizer->normalize('[2020, 2021]'); // '[2020,2021]'
```

The normalizer only:

* removes spaces around the value and next to brackets, `,`, `..` and `/`
* writes letters in upper case: `20xx` becomes `20XX`
* replaces `?~` after a part of a date by `%`: `1950?~` becomes `1950%`

It returns input that this does not make valid unchanged, such as `May 2020`, `2001 - 10` (a month or a range) and `-2`
(2 BCE or 3 BCE).

### Humanizing

```php
$humanizer = \EDTF\EdtfFactory::newHumanizerForLanguage( 'en' );
$humanizer->humanize($edtfValue); // string
````

### Object model

```php
$edtfValue->getMax(); // int
$edtfValue->getMin(); // int
$edtfValue->covers(\EDTF\EdtfValue $anotherValue); // bool
```

```php
$edtfDate->getYear(); // ?int
$edtfDate->getQualification(); // \EDTF\Model\Qualification
```

## EDTF support and limits

All level 0, 1 and 2 EDTF formats can be parsed and represented.

Humanization has these limits:

* Unspecified digit before a specified one in a year (EDTF level 2): `19X5` (some year from 1905 to 1995 ending in 5)
* Qualification of an unspecified month or day (EDTF level 2): `2004-06-?XX` (reads as if the whole date were uncertain)

## Installation

To use the EDTF library in your project, simply add a dependency on professional-wiki/edtf
to your project's `composer.json` file. Here is a minimal example of a `composer.json`
file that just defines a dependency on EDTF 4.x:

```json
{
    "require": {
        "professional-wiki/edtf": "~4.0"
    }
}
```

## Development

Start by installing the project dependencies by executing

    composer update

You can run the tests by executing

    make test
    
You can run style checks and static analysis by executing

    make cs
    
To run all CI checks, execute

    make
    
You can also invoke PHPUnit directly to pass it arguments, as follows

    vendor/bin/phpunit --filter SomeClassNameOrFilter

## Release notes

See [CHANGELOG.md](CHANGELOG.md) for the changes in each version.

[Professional Wiki]: https://professional.wiki
[Extended Date/Time Format]: https://www.loc.gov/standards/datetime/
[initial development]: https://www.wikibase.consulting/wikibase-edtf/
[software development]: https://professional.wiki/en/mediawiki-development
