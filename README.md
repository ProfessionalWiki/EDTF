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

### Version 4.1.0 - 2026-12-22

* Added `EdtfFactory::newNormalizer`, for an `EdtfNormalizer` that corrects spaces next to separators, letter case and
  `?~` in input that is almost valid EDTF: `[2020, 2021]` becomes `[2020,2021]`. The parser and validator still reject
  the uncorrected form
* Updated translations: Galician and Luxembourgish now cover nearly every message, so Galician `1985-04` is "Abril de
  1985" instead of "April 1985". Some Simplified Chinese readings changed

### Version 4.0.0 - 2026-12-17

Requirements:

* Changed the requirements to PHP 8.2 or later and the mbstring extension; `nesbot/carbon` is no longer installed with
  EDTF, so require it yourself if your code uses it

Validation:

* Changed validation to reject what the EDTF specification does not define, which can make stored values invalid:
  lowercase letters (`20xx`), spaces (`[2020, 2021]`), years of fewer than four digits (`-50/110`) and `Y` before four
  digits or fewer (`Y1000`), unspecified digits in a date with a time (`19XX-05-11T10:00:00`), qualified seasons
  (`2001-21~`), significant digits on anything but a year on its own (`1950S2/2000`), `U` in months and days
  (`1985-UU`), and more than one qualifier on one part (`?2004?-06`)
* Changed validation to accept intervals whose sides overlap, such as `1985/1985` and `19X5/1950`, rejecting only an
  end entirely before the start, and to accept `19XX-02-29` and set ranges with equal ends such as `[1985..1985]`

Bounds, which can change stored `getMin` and `getMax` values:

* Fixed `getMin` and `getMax` shifting by PHP's default time zone: under `America/New_York`, `1985` started at 05:00
  UTC, so bounds stored under a time zone other than UTC need recomputing
* Fixed months and days of an unknown year: `XXXX-12` now spans 1 December of year 0 to 31 December 9999 instead of
  1 January 1970
* Fixed open ends: `[..1985]` now starts at `PHP_INT_MIN` instead of 1 January 1970, and `getMax` of `1985/..` returns
  `PHP_INT_MAX` instead of throwing
* Changed Southern Hemisphere seasons to their own months: `2001-29`, spring, is now September to November 2001
  instead of March to May, so `2001-29/2001-31` is now invalid
* Changed a date-time with a UTC offset to span its own day: `1985-04-12T23:20:30-05:00` now spans 05:00 UTC on
  12 April to 04:59:59 UTC on 13 April instead of 12 April in UTC

Humanization:

* Changed English readings: `1985-04-12` is now "April 12, 1985" instead of "April 12th, 1985", and `1850~` "Circa
  1850" instead of "Circa 1850 (date is approximate)"
* Changed years before year 1 to count year 0 as 1 BCE, as EDTF does: `-0044` is now "45 BCE" instead of "Year 44
  BC", so a value entered as `-0044` for 44 BC needs to be `-0043`
* Changed `Humanizer::humanize` to return a reading for sets: `[1985,1990]` is now "1985 or 1990" instead of ""
* Changed each value to be humanized wholly in one language: the requested one, its fallback, or English. Only German,
  Polish, Saraiki, Slovenian and Somali have every message so far, so other languages read values in English that
  3.3.0 translated, such as French `1985-04` "April 1985" instead of "avril 1985". Translations from translatewiki.net
  come in later 4.x releases
* Changed every humanization to start with a capital letter

API:

* Removed `ExtDate::uncertain` and `ExtDate::approximate` (use `isUncertain` and `isApproximate`),
  `UnspecifiedDigit::century` and `UnspecifiedDigit::decade` (use `yearHasOnlyLastDigitsUnspecified()` and
  `getYear() === 2` or `1`), and `ExtDate::setDatetimeFactory`, which configured Carbon
* Changed `ExtDate::getYear` to return 0 instead of null for a parsed fully unspecified year such as `XXXX-12`; use
  `getUnspecifiedDigit()->fullyUnspecifiedYear()` to tell it from year 0
* Changed constructors to throw `InvalidArgumentException` for values the parser rejects, such as
  `new ExtDate( 1985, 13 )`, `new Season( 2001, 42 )` and `new Set( [] )`
* Changed `Set::getDates` to throw `OverflowException` for a range of more than `Set::MAX_DATES` (50,000) dates
* Added native `ExtDate|Season` types to `Interval::getStartDate`, `Interval::getEndDate` and `getDate` of
  `IntervalSide`, `SingleDateSetElement` and `OpenSetElement`; subclasses that override them must declare them too
* Deprecated `Set::isEmpty`, which now always returns false
* Added `ExtDate::getPossibleMonths`, `ExtDate::getPossibleDays` and `ExtDate::getPossibleDaysOfMonth`, the months and
  days a date with unspecified digits can be in, and `UnspecifiedDigit::monthDigits` and `UnspecifiedDigit::dayDigits`

### Version 3.3.0 - 2026-12-03

* Fixed months and days with an unspecified last digit being humanized as one value: `1985-1X` is now "October to
  December 1985" instead of "October 1985"
* Fixed the number after `S` being read as the number of insignificant digits: `1950S3` now spans 1950 to 1959 instead
  of 1000 to 1999, and `-1950S2` is no longer rejected
* Fixed the range of a year with an unspecified digit before a specified one, and of a negative year with unspecified
  digits: `19X5` now spans 1905 to 1995 instead of 1905 to 1909, and `-19XX` -1999 to -1900 instead of ending before
  it starts
* Changed interval validity to follow these ranges: `19X5/1950` is now invalid, since its start can be as late as 1995,
  and `-XXXX/2000` is now valid
* Changed the humanization of a year with unspecified last digits: on its own, `197X` is now "Some year in the 1970s
  (decade)" instead of "1970s", and `1XXX` "Some year in the 1000s (millennium)" instead of "1000"; elsewhere, such as
  before Christ or in a season, it always ends in s: `-19XX` is now "1900s BC" instead of "1900 BC"
* Added `UnspecifiedDigit::monthHasOnlyLastDigitUnspecified`, `UnspecifiedDigit::dayHasOnlyLastDigitUnspecified` and
  `UnspecifiedDigit::yearHasOnlyLastDigitsUnspecified`
* Deprecated `UnspecifiedDigit::century` and `UnspecifiedDigit::decade`: use `yearHasOnlyLastDigitsUnspecified` with
  `getYear`, the number of unspecified year digits
* Improved translations

### Version 3.2.0 - 2026-12-02

* Fixed winter seasons ending before they start: `2010-24` now ends in February 2011
* Fixed seasons of a partly unspecified year covering only their first year: `19XX-24` now covers the winters of 1900
  to 1999 and is humanized as "Winter 1900s" instead of "Winter 1900"
* Fixed year 0 in dates and seasons: `0000-12` is now December of year 0 instead of a month without a year, and
  `0000-21` no longer throws a `TypeError` when parsed or validated
* Added support for seasons of a fully unspecified year: `XXXX-21` covers the spring of every year from 0 to 9999 and
  is humanized as "Spring of unknown year"
* Changed the humanization of a fully unspecified year such as `XXXX` from "Year 0" to "Unknown year"
* Added `Season::getStartYear`, `Season::getEndYear` and `Season::getUnspecifiedDigit`
* Improved translations

### Version 3.1.0 - 2025-09-23

* Added support for installation with a newer version of a used date time library (`nesbot/carbon` 3.x)
* Improved translations

### Version 3.0.2 - 2025-05-12

* Improved translations

### Version 3.0.1 - 2024-05-03

* Fixed "Undefined array key" warning when combining approximation qualifiers
* Improved translations

### Version 3.0.0 - 2023-01-18

Functional changes:

* Improved humanization of uncertain and approximate dates
* Improved capitalization in humanization, especially for French
* Various translation updates from TranslateWiki, improving humanization for many languages
* Added support for pluralization in humanization, for use by TranslateWiki

Breaking API changes:

* Removed parameter of `ExtDate::uncertain`
* Removed parameter of `ExtDate::approximate`
* Renamed `FrenchStrategy` to `DefaultStrategy`
* Made `Qualification` constructor arguments required

Further API changes:

* Deprecated `ExtDate::uncertain` in favour of `ExtDate::isUncertain`
* Deprecated `ExtDate::approximate` in favour of `ExtDate::isApproximate`
* Added `Qualification::newFullyKnown`
* Added `Qualification::isFullyKnown`
* Added `Qualification::dayIsKnown`
* Added `Qualification::monthIsKnown`
* Added `Qualification::yearIsKnown`
* Added `Qualification::isUncertain`, replacing `Qualification::uncertain`
* Added `Qualification::dayIsUncertain`
* Added `Qualification::monthIsUncertain`
* Added `Qualification::yearIsUncertain`
* Added `Qualification::isApproximate`, replacing `Qualification::approximate`
* Added `Qualification::dayIsApproximate`
* Added `Qualification::monthIsApproximate`
* Added `Qualification::yearIsApproximate`
* Added `Qualification::isUniform`
* Added `Qualification::monthAndYearHaveTheSameQualification`
* Added `ExtDate::isUniformlyQualified`

### Version 2.0.2 - 2022-04-29

* Improved translations

### Version 2.0.1 - 2022-02-19

* `?` is no longer recognized as valid date

### Version 2.0.0 - 2021-04-28

* Fixed performance issue for sets with large range elements like `1000-01-01..2000-12-30`
* Fixed humanization of sets with more than one element, of which at least one an open range
* Improved humanization of sets with range elements like `2000..2010`
* Intervals and set ranges with end dates earlier than their start dates are now rejected
* Various breaking changes to the `Set` class
  * Constructor signature changed
  * Removed `hasOpenStart` and `hasOpenEnd`
  * Removed `isSingleElement`
* Added `Set::isEmpty`
* Added `Set::getElements`
* Added `SetElement` interface with implementations
  * `OpenSetElement`
  * `RangeSetElement`
  * `SingleDateSetElement`
* `ExtDate::precision` and `Season::precision` are now guaranteed to return an integer
* `precisionAsString` in `ExtDate` and `Season` is now guaranteed to return a non-empty string

### Version 1.3.0 - 2021-04-26

* Fixed season support in intervals
* Fixed parsing of open sets with an extra space like `{ ..2021}` (thanks @chaudbak)
* Added `ExtDate::iso8601` and `ExtDateTime::iso8601` (thanks @seth-shaw-unlv)
* Added `ParsingResult::getErrorMessage`

### Version 1.2.0 - 2021-04-16

* Improved humanization of open sets

### Version 1.1.0 - 2021-03-20

* Added internationalization to the `StructuredHumanizer` service
* Fixed handling of "year 0"

### Version 1.0.0 - 2021-03-19

* [Initial release] with
    * Support for EDTF levels 0, 1 and 2
    * Parsing
    * Object model
    * Internationalized humanization
    * Validation service
    * Example data

[Professional Wiki]: https://professional.wiki
[Extended Date/Time Format]: https://www.loc.gov/standards/datetime/
[initial development]: https://www.wikibase.consulting/wikibase-edtf/
[initial release]: https://www.wikibase.consulting/wikibase-edtf/
[software development]: https://professional.wiki/en/mediawiki-development
