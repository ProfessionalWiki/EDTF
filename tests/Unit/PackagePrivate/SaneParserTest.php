<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate;

use EDTF\PackagePrivate\SaneParser;
use PHPUnit\Framework\TestCase;

/**
 * @covers \EDTF\PackagePrivate\SaneParser
 * @covers \EDTF\ParsingResult
 */
class SaneParserTest extends TestCase {

	/**
	 * @dataProvider errorMessageProvider
	 */
	public function testInvalidEdtfResultsInErrorMessage( string $input, string $expectedError ): void {
		$parser = new SaneParser();

		$this->assertSame(
			$expectedError,
			$parser->parse( $input )->getErrorMessage()
		);
	}

	public function errorMessageProvider(): iterable {
		yield [ '', "Can't create EDTF from empty string" ];
		yield [ "2000\n", 'EDTF cannot contain line breaks or tabs' ];
		yield [ "\t2000", 'EDTF cannot contain line breaks or tabs' ];
		yield [ '../..', 'Interval needs to have one normal side' ];
		yield [ '2000/2001/2002', 'Intervals can contain / only once' ];
		yield [ '2001/2000', 'The start date of an interval needs to end before its end date begins' ];
		yield [ '2000/~', 'In ~, the date needs a year such as 1985 or XXXX' ];
		yield [ '985', 'In 985, a year needs four digits and no Y, such as 0985, or a Y if it is after 9999 or before -9999' ];
		yield [ 'Y2004', 'In Y2004, a year needs four digits and no Y, such as 0985, or a Y if it is after 9999 or before -9999' ];
		yield [ '99999999999', 'In 99999999999, a year needs four digits and no Y, such as 0985, or a Y if it is after 9999 or before -9999' ];
		yield [ '985-04-12', 'In 985-04-12, a year before a month or season needs four digits and no Y' ];
		yield [ 'Y19850-21', 'In Y19850-21, a year before a month or season needs four digits and no Y' ];
		yield [ '{2001..2000}', 'The start date of a set range needs to end before its end date begins' ];
		yield [ '{2000..2001..2002}', 'Set members can contain .. only once' ];
		yield [ '{..2000..}', 'Set members can contain .. only once' ];
		yield [ '[2000}', 'In [2000}, a set that starts with [ needs to end with ]' ];
		yield [ '{2000', 'In {2000, a set that starts with { needs to end with }' ];
		yield [ '1950S2/2000', 'Interval sides cannot have significant digits' ];
		yield [ '1950S2-06', 'In 1950S2-06, only a plain year such as 1950 can have significant digits' ];
		yield [ '1950S0', 'In 1950S0, the number of significant digits needs to be at least 1' ];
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
		yield [ ' {2000/2001}', 'Sets can only contain dates (without time) and seasons' ];
		yield [ '{2000/2001,2002/2003}', 'Sets can only contain dates (without time) and seasons' ];
		yield [ '{[2000..2001]}', 'Sets can only contain dates (without time) and seasons' ];
		yield [ '{2000}/{2001}', 'Invalid edtf format {2000}' ];
		yield [ '{}', 'Sets cannot be empty' ];
		yield [ '{2000,}', 'Set members cannot be empty' ];
		yield [ '?', 'In ?, the date needs a year such as 1985 or XXXX' ];
		yield [ '2000/?', 'In ?, the date needs a year such as 1985 or XXXX' ];
		yield [ '1985/ ..', 'Open (..) and unknown (empty) interval sides cannot contain spaces' ];
		yield [ ' /1985', 'Open (..) and unknown (empty) interval sides cannot contain spaces' ];
		yield [ '196x', 'In 196x, letters need to be upper case' ];
		yield [ '1985-04-12t23:20:30', 'In 1985-04-12t23:20:30, letters need to be upper case' ];
		yield [ '196x/1970', 'In 196x, letters need to be upper case' ];
		yield [ '2004/open', 'Invalid edtf format open' ];
	}

}
