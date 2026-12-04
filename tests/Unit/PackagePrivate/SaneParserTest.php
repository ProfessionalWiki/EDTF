<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate;

use EDTF\PackagePrivate\SaneParser;
use EDTF\ParsingResult;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( SaneParser::class )]
#[CoversClass( ParsingResult::class )]
class SaneParserTest extends TestCase {

	#[DataProvider( 'errorMessageProvider' )]
	public function testInvalidEdtfResultsInErrorMessage( string $input, string $expectedError ): void {
		$parser = new SaneParser();

		$this->assertSame(
			$expectedError,
			$parser->parse( $input )->getErrorMessage()
		);
	}

	/**
	 * @return iterable<array{string, string}>
	 */
	public static function errorMessageProvider(): iterable {
		yield [ '', "Can't create EDTF from empty string" ];
		yield [ "2000\n", 'EDTF cannot contain line breaks or tabs' ];
		yield [ "\t2000", 'EDTF cannot contain line breaks or tabs' ];
		yield [ '1985 / 1990', 'EDTF cannot contain spaces' ];
		yield [ ' {2000}', 'EDTF cannot contain spaces' ];
		yield [ "2000\u{202F}", 'EDTF cannot contain spaces' ];
		yield [ '../..', 'Interval needs to have one normal side' ];
		yield [ '2000/2001/2002', 'Intervals can contain / only once' ];
		yield [ '2001/2000', 'The start date of an interval cannot be after its end date' ];
		yield [ '2000/~', 'In ~, the date needs a year such as 1985 or XXXX' ];
		yield [ '985', 'In 985, a year needs four digits and no Y, such as 0985, or a Y if it is after 9999 or before -9999' ];
		yield [ 'Y2004', 'In Y2004, a year needs four digits and no Y, such as 0985, or a Y if it is after 9999 or before -9999' ];
		yield [ '99999999999', 'In 99999999999, a year needs four digits and no Y, such as 0985, or a Y if it is after 9999 or before -9999' ];
		yield [ '985-04-12', 'In 985-04-12, a year before a month or season needs four digits and no Y' ];
		yield [ 'Y19850-21', 'In Y19850-21, a year before a month or season needs four digits and no Y' ];
		yield [ 'YX0000', 'In YX0000, a year with Y cannot have X digits' ];
		yield [ 'Y19XX', 'In Y19XX, a year needs four digits and no Y, such as 0985, or a Y if it is after 9999 or before -9999' ];
		yield [ '+1985-04-12', 'In +1985-04-12, a year cannot have a plus sign' ];
		yield [ '-0000', 'In -0000, year 0 cannot have a minus sign' ];
		yield [ 'Y010000', 'In Y010000, a year with Y cannot have a leading zero' ];
		yield [ 'Y1E0', 'In Y1E0, the exponent after E cannot start with 0' ];
		yield [
			'Y-9223372036854775808',
			'Year in Y-9223372036854775808 is out of range. '
				. 'Accepted years are between -9223372036854775807 and 9223372036854775807'
		];
		yield [
			'Y1E19S30',
			'Year in Y1E19S30 is out of range. Accepted years are between -9223372036854775807 and 9223372036854775807'
		];
		yield [
			'Y9E18S1',
			'In Y9E18S1, the significant digits allow years out of range. '
				. 'Accepted years are between -9223372036854775807 and 9223372036854775807'
		];
		yield [ '{2001..2000}', 'The start date of a set range cannot be after its end date' ];
		yield [ '{1980..198X}', 'Dates in set ranges cannot have unspecified digits' ];
		yield [ '{1950S2..1990}', 'Dates in set ranges cannot have significant digits' ];
		yield [ '{1985/1986..1990}', 'Ranges in sets can only contain dates' ];
		yield [ '{2000..2001..2002}', 'Set members can contain .. only once' ];
		yield [ '{..2000..}', 'Set members can contain .. only once' ];
		yield [ '{..}', 'Invalid set element' ];
		yield [ '[1000,..2000]', 'Only the first member of a set can have .. at its start' ];
		yield [ '[1985..,1990]', 'Only the last member of a set can have .. at its end' ];
		yield [ '[2000}', 'In [2000}, a set that starts with [ needs to end with ]' ];
		yield [ '{2000', 'In {2000, a set that starts with { needs to end with }' ];
		yield [ '1950S2/2000', 'Interval sides cannot have significant digits' ];
		yield [ '1950S2-06', 'In 1950S2-06, only a plain year such as 1950 can have significant digits' ];
		yield [ '1950S0', 'In 1950S0, the number of significant digits needs to be at least 1' ];
		yield [ '1950S00', 'In 1950S00, the number of significant digits needs to be at least 1' ];
		yield [ 'Y1E18S0', 'In Y1E18S0, the number of significant digits needs to be at least 1' ];
		yield [ 'Y171010000S03', 'In Y171010000S03, the number of significant digits cannot start with 0' ];
		yield [ '1950S5', 'In 1950S5, the number of significant digits needs to be at most 4, the number of digits in the year' ];
		yield [ '2001-21?', 'In 2001-21?, a season cannot be uncertain or approximate' ];
		yield [ '2001-13?', 'In 2001-13?, 13 is neither a month from 01 to 12 nor a season from 21 to 41' ];
		yield [ '2000-13-01', 'In 2000-13-01, a day can only follow a month from 01 to 12' ];
		yield [ '2000-21-01?', 'In 2000-21-01?, a day can only follow a month from 01 to 12' ];
		yield [ '~2004?', 'In ~2004?, more than one qualifier applies to the year; write ? and ~ together as %' ];
		yield [ '~2004?-06?', 'In ~2004?-06?, more than one qualifier applies to the year' ];
		yield [ '2004-?06~', 'In 2004-?06~, more than one qualifier applies to the month; write ? and ~ together as %' ];
		yield [ '2004-06-~11%', 'In 2004-06-~11%, more than one qualifier applies to the day' ];
		yield [ '2004-06?-11~', 'In 2004-06?-11~, more than one qualifier applies to the year' ];
		yield [ '~2001-21?', 'In ~2001-21?, a season cannot be uncertain or approximate' ];
		yield [ '{2000/2001}', 'Sets can only contain dates (without time) and seasons' ];
		yield [ '[2000/2001]', 'Sets can only contain dates (without time) and seasons' ];
		yield [ '{2000/2001,2002/2003}', 'Sets can only contain dates (without time) and seasons' ];
		yield [ '{[2000..2001]}', 'Sets can only contain dates (without time) and seasons' ];
		yield [ '{2000}/{2001}', 'Invalid edtf format {2000}' ];
		yield [ '{}', 'Sets cannot be empty' ];
		yield [ '{2000,}', 'Set members cannot be empty' ];
		yield [ '?', 'In ?, the date needs a year such as 1985 or XXXX' ];
		yield [ '2000/?', 'In ?, the date needs a year such as 1985 or XXXX' ];
		yield [ '196x', 'In 196x, letters need to be upper case' ];
		yield [ '1985-04-12t23:20:30', 'In 1985-04-12t23:20:30, letters need to be upper case' ];
		yield [ '196x/1970', 'In 196x, letters need to be upper case' ];
		yield [ '2004/open', 'Invalid edtf format open' ];
	}

	public function testVeryLongYearAtSetRangeEndGetsTheYearError(): void {
		// Twice PCRE's default backtrack limit, which a regex splitting the member at .. would run into
		$year = str_repeat( '1', 2_000_000 );

		$this->assertStringEndsWith(
			', a year needs four digits and no Y, such as 0985, or a Y if it is after 9999 or before -9999',
			( new SaneParser() )->parse( "[1985..$year]" )->getErrorMessage()
		);
	}

}
