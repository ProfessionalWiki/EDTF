<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Functional;

use EDTF\ExampleData\ValidEdtfStrings;
use EDTF\PackagePrivate\LeapYears;
use EDTF\PackagePrivate\Parser\ParsedDate;
use EDTF\PackagePrivate\Parser\Parser;
use EDTF\PackagePrivate\Parser\ParserValidator;
use EDTF\PackagePrivate\Parser\YearNumber;
use EDTF\PackagePrivate\Validator;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

#[CoversClass( Validator::class )]
#[CoversClass( ValidEdtfStrings::class )]
#[CoversClass( Parser::class )]
#[CoversClass( ParsedDate::class )]
#[CoversClass( ParserValidator::class )]
#[CoversClass( LeapYears::class )]
#[CoversClass( YearNumber::class )]
class EdtfValidatorTest extends TestCase {

	#[DataProvider( 'validValueProvider' )]
	public function testValidEdtf( string $validEdtf ): void {
		$this->assertTrue(
			Validator::newInstance()->isValidEdtf( $validEdtf )
		);
	}

	public static function validValueProvider(): Generator {
		foreach ( ValidEdtfStrings::all() as $key => $value ) {
			yield $key => [ $value ];
		}

		yield 'interval from a fully unspecified year before Christ' => [ '-XXXX/2000' ];
		yield 'interval from a leap day of a year with an unspecified digit' => [ '19X4-02-29/1990' ];
		yield 'interval from a year to the same year' => [ '1985/1985' ];
		yield 'interval from a southern winter to the southern summer of the same year' => [ '2001-32/2001-30' ];
		yield 'interval from a year with an unspecified digit to a year in its range' => [ '19X5/1950' ];
		yield 'set with a member with an unspecified digit' => [ '[1985-1X,1990]' ];
		yield 'set range from a year whose digits are all significant' => [ '{1950S4..1990}' ];
		yield 'set open before an approximate year' => [ '[..1985~]' ];
		yield 'set open before a year with unspecified digits' => [ '[..198X]' ];
		yield 'set open after a month with an unspecified digit' => [ '{1985-1X..}' ];
		yield 'set open before a fully unspecified year' => [ '[..XXXX]' ];
		yield 'set open after an uncertain year' => [ '{1985?..}' ];
		yield 'set with the same member more than once' => [ '[2000,2000,2000]' ];
		yield 'set with overlapping ranges' => [ '[1000..2000,1100..1900]' ];
		yield 'date-time before Christ' => [ '-1985-04-12T10:00:00' ];
		yield 'date-time on the last day of a year' => [ '1985-12-31T23:59:59' ];
		yield 'interval from a year whose digits are all significant' => [ '1950S4/2000' ];
		yield 'year with one significant digit' => [ '1950S1' ];
		yield 'year with ten significant digits' => [ 'Y1710100000S10' ];
		yield 'year with a leading zero whose every digit is significant' => [ '0985S4' ];
		yield 'exponential year whose every digit is significant' => [ 'Y17E7S9' ];

		yield 'leap day of a century whose earliest year is not a leap year' => [ '19XX-02-29' ];
		yield 'leap day of a century year divisible by 400' => [ '2000-02-29' ];
		yield 'leap day of a fully unspecified year' => [ 'XXXX-02-29' ];
		yield 'last day of a month whose unspecified digit allows a month of 31 days' => [ '2000-0X-31' ];
		yield 'last day of December, which a month with an unspecified first digit allows' => [ '2000-X2-31' ];
		yield 'days 20 to 29 of February of a century with leap years' => [ '19XX-02-2X' ];
		yield 'days 20 to 28 of February of a year that is not a leap year' => [ '1900-02-2X' ];
		yield 'days 30 to 39 of a month whose only such day is the 30th' => [ '2000-04-3X' ];

		yield 'qualifiers after the year and before the month' => [ '2004?-~06' ];
		yield 'qualifiers after the month and before the day' => [ '2004-06~-~11' ];
		yield 'Y before -10000' => [ 'Y-10000' ];
		yield 'Y before an exponential year of four digits' => [ 'Y1E3' ];
		yield 'unspecified millennium before Christ whose last year is year 0' => [ '-0XXX' ];
		yield 'exponential year 0' => [ 'Y0E5' ];
		yield 'exponential year 0 with more zeros than an int holds' => [ 'Y0E400' ];

		yield 'latest year an int holds' => [ 'Y9223372036854775807' ];
		yield 'earliest year, the negative of the latest' => [ 'Y-9223372036854775807' ];
		yield 'exponential year just before the latest' => [ 'Y922337203685477580E1' ];
		yield 'latest year whose significant digits allow only years an int holds' => [ 'Y9223372036854775799S18' ];
		yield 'interval between years after the int range of timestamps' => [ 'Y1E15/Y2E15' ];
		yield 'interval between years before the int range of timestamps' => [ 'Y-2E15/Y-1E15' ];
	}

	#[DataProvider( 'invalidValueProvider' )]
	public function testInvalidEdtf( string $invalidEdtf ): void {
		$this->assertFalse(
			Validator::newInstance()->isValidEdtf( $invalidEdtf )
		);
	}

	public static function invalidValueProvider(): Generator {
		yield 'empty string' => [ '' ];
		yield 'Question mark (https://github.com/ProfessionalWiki/EDTF/issues/74)' => [ '?' ];
		yield 'random stuff' => [ '~=[,,_,,]:3' ];

		yield 'stuff after valid date' => [ '1985wtf' ];
		yield 'stuff before valid date' => [ 'wtf1985' ];
		yield 'stuff inside valid date' => [ '19wtf85' ];

		yield 'qualifier without a year' => [ '~' ];
		yield 'plus sign without a year' => [ '+' ];
		yield 'month without a year' => [ '--05' ];
		yield 'date followed by a line break' => [ "2000\n" ];
		yield 'interval with a line break before its slash' => [ "2000\n/2001" ];
		yield 'set followed by a line break' => [ "{2000}\n" ];
		yield 'date with a space inside its year' => [ '20 00' ];
		yield 'date with a space before it' => [ ' 2000' ];
		yield 'date with a space after it' => [ '2000 ' ];
		yield 'set with a space after its comma' => [ '[2020, 2021]' ];

		yield 'year of three digits before Christ' => [ '-985' ];
		yield 'exponential year without Y' => [ '17E7' ];
		yield 'Y before a year of four digits and a leading zero' => [ 'Y09999' ];
		yield 'day of a year of five digits' => [ '19850-04-12' ];
		yield 'Y before a year with unspecified last digits' => [ 'Y1XXXX' ];
		yield 'year with a plus sign' => [ '+1985' ];
		yield 'Y before a year with a plus sign' => [ 'Y+19850' ];
		yield 'year 0 with a minus sign' => [ '-0000' ];
		yield 'day of year 0 with a minus sign' => [ '-0000-01-01' ];
		yield 'exponential year 0 with a minus sign' => [ 'Y-0E5' ];
		yield 'Y before a year with a leading zero' => [ 'Y010000' ];
		yield 'Y before a year before -9999 with a leading zero' => [ 'Y-010000' ];
		yield 'exponential year with a leading zero' => [ 'Y01E5' ];
		yield 'exponent 0' => [ 'Y1E0' ];
		yield 'exponent with a leading zero' => [ 'Y1E05' ];

		yield 'day too high' => [ '2021-01-32' ];
		yield 'month too high' => [ '2021-13-01' ];
		yield 'too many days for non-leap year' => [ '1900-02-29' ];
		yield 'day after the last day of a month of 30 days' => [ '2000-04-31' ];
		yield 'February 30th of a leap year' => [ '2000-02-30' ];
		yield 'February 30th or 31st' => [ '2000-02-3X' ];
		yield 'last day of a month whose unspecified digit allows only a month of 30 days' => [ '2000-X4-31' ];
		yield 'leap day of a year whose unspecified digit allows no leap year' => [ '19X1-02-29' ];
		yield 'day 00' => [ '2000-01-00' ];
		yield 'date-time on day 00' => [ '1985-04-00T10:00:00Z' ];
		yield 'month 00' => [ '1985-00' ];
		yield 'day of month 00' => [ '2000-00-05' ];
		yield 'day of a season' => [ '2000-21-29' ];

		yield 'date-time with unspecified year digits' => [ '19XX-05-11T10:00:00' ];
		yield 'date-time at midnight with an unspecified month digit' => [ '1985-0X-11T00:00:00' ];
		yield 'date-time with an unspecified day' => [ '1985-04-XXT10:00:00' ];
		yield 'date-time with month 00' => [ '1985-00-11T10:00:00' ];
		yield 'date-time with day 00' => [ '1985-04-00T10:00:00' ];
		yield 'date-time with a season' => [ '2001-21-11T10:00:00' ];
		yield 'date-time without a year' => [ '-05-11T10:00:00' ];
		yield 'date-time with a five-digit year' => [ '19850-04-12T10:00:00' ];
		yield 'date-time with a Y-prefixed year' => [ 'Y1985-04-12T10:00:00' ];
		yield 'date-time with a plus sign before its year' => [ '+1985-04-12T10:00:00' ];
		yield 'date-time with significant digits' => [ '1950S2-05-11T10:00:00' ];
		yield 'uncertain date-time' => [ '1985-04-12?T10:00:00' ];
		yield 'date-time with an uncertain year' => [ '?1985-04-12T10:00:00' ];
		yield 'date-time with an approximate day' => [ '1985-04-~12T10:00:00' ];
		yield 'interval from a date-time' => [ '1985-04-12T00:00:00/1986' ];
		yield 'interval to a date-time' => [ '1985/1986-01-01T10:00:00Z' ];
		yield 'interval from a year with significant digits' => [ '1950S2/2000' ];
		yield 'interval to a year with significant digits' => [ '1900/1950S2' ];

		yield 'month of a year with significant digits' => [ '1950S2-06' ];
		yield 'month of a year whose digits are all significant' => [ '1950S4-06' ];
		yield 'season of a year with significant digits' => [ '1900S2-21' ];
		yield 'approximate year with significant digits' => [ '1950S2~' ];
		yield 'year with significant digits and a qualifier before it' => [ '?1950S2' ];
		yield 'year with unspecified and significant digits' => [ '19XXS3' ];
		yield 'zero significant digits' => [ '1950S0' ];
		yield 'zero significant digits written with two digits' => [ '1950S00' ];
		yield 'number of significant digits with a leading zero' => [ '1950S02' ];
		yield 'more significant digits than the year has' => [ '1950S5' ];
		yield 'more significant digits than a year before Christ has' => [ '-1950S5' ];
		yield 'more significant digits than an exponential year has' => [ 'Y17E7S10' ];
		yield 'more significant digits than exponential year 0 has' => [ 'Y0E5S2' ];
		yield 'significant digits without a year' => [ 'S2' ];

		yield 'uncertain season' => [ '2001-21?' ];
		yield 'approximate season' => [ '2001-21~' ];
		yield 'uncertain and approximate season' => [ '2001-21%' ];
		yield 'season of an uncertain year' => [ '?2001-21' ];
		yield 'season of an approximate year' => [ '2001~-21' ];
		yield 'approximate season of a year that is not' => [ '2001-~21' ];
		yield 'uncertain quarter' => [ '2001-33?' ];
		yield 'interval from an uncertain season' => [ '2001-21?/2002' ];

		yield 'qualified season of the 2012 draft' => [ '2001-21^southernHemisphere' ];
		yield 'season of a year closed by a grouping parenthesis of the 2012 draft' => [ '2001)-21' ];
		yield 'month opened by a grouping parenthesis of the 2012 draft' => [ '2004-(06' ];
		yield 'day opened by a grouping parenthesis of the 2012 draft' => [ '2004-06-(11' ];
		yield 'day closed by a grouping parenthesis of the 2012 draft' => [ '2004-06-11)' ];

		yield 'year with a qualifier on each side' => [ '~2004?' ];
		yield 'year with the same qualifier on each side' => [ '~2004~' ];
		yield 'year with a qualifier that the one on its other side includes' => [ '?2004%' ];
		yield 'month with a qualifier on each side' => [ '2004-~06?' ];
		yield 'day with a qualifier on each side' => [ '2004-06-~11?' ];
		yield 'qualifier before the year and after the month' => [ '?2004-06~-11' ];
		yield 'qualifiers after the year and after the month' => [ '2004?-06~' ];
		yield 'same qualifier after the year and after the month' => [ '2004?-06?' ];
		yield 'qualifiers after the month and after the day' => [ '2004-06?-11~' ];
		yield 'qualifier before the year and after the day' => [ '~2004-06-11?' ];
		yield 'qualifier before the month and after the day' => [ '2004-~06-11?' ];
		yield 'interval from a year with a qualifier on each side' => [ '~2004?/2005' ];

		yield 'different precision in set' => [ '{1987-10..1988}' ];
		yield 'later start than end in set range' => [ '{2002..2001}' ];
		yield 'set range from a day of an unknown year before Christ' => [ '{-XXXX-12-30..1980-01-02}' ];
		yield 'set range to a fully unspecified year' => [ '{-2000..XXXX}' ];
		yield 'set range from a year with unspecified digits' => [ '{19XX..2000}' ];
		yield 'set range to a month with an unspecified digit' => [ '{1985-01..1985-1X}' ];
		yield 'set open before a member after the first' => [ '[1000,..2000,3000]' ];
		yield 'set open before its first member and a later one' => [ '[..1000,..2000]' ];
		yield 'set open after a member before the last' => [ '[1985,1990..,2000]' ];
		yield 'set open after its last member and an earlier one' => [ '[1985..,1990..]' ];
		yield 'set opened by a curly bracket and closed by a square one' => [ '{2000]' ];
		yield 'set opened by a square bracket and closed by a curly one' => [ '[2000}' ];
		yield 'set closed by a vertical bar' => [ '{2000|' ];

		yield 'later start than end in interval' => [ '2002/2001' ];
		yield 'interval from a southern spring to the southern autumn of the same year' => [ '2001-29/2001-31' ];

		yield 'year after the latest supported' => [ 'Y9223372036854775808' ];
		yield 'year before the earliest supported' => [ 'Y-9223372036854775808' ];
		yield 'exponential year just after the latest supported' => [ 'Y922337203685477581E1' ];
		yield 'year whose significant digits allow a year after the latest supported' => [ 'Y9223372036854775800S18' ];
		yield 'exponential year too large for a float' => [ 'Y1E400' ];
		yield 'exponential year with an exponent too large to write out' => [ 'Y1E99999999999999' ];
		yield 'exponential year with an exponent too large for a float' => [ 'Y1E' . str_repeat( '9', 309 ) ];
		yield 'year with U, which is not an EDTF digit' => [ '19U5' ];
		yield 'month with U as its last digit' => [ '1985-1U' ];
		yield 'month with U as its first digit' => [ '1985-U1' ];
		yield 'day with U as its last digit' => [ '1985-04-1U' ];
		yield 'day with U as its first digit' => [ '1985-04-U1' ];

		yield 'year with a lowercase x' => [ '196x' ];
		yield 'month with a lowercase x' => [ '1985-0x' ];
		yield 'day with a lowercase x' => [ '1985-04-xx' ];
		yield 'year prefixed with a lowercase y' => [ 'y170000002' ];
		yield 'exponential year with a lowercase e' => [ 'Y17e7' ];
		yield 'significant digits with a lowercase s' => [ '1950s2' ];
		yield 'date-time with a lowercase t' => [ '1985-04-12t23:20:30' ];
		yield 'date-time with a lowercase z' => [ '1985-04-12T23:20:30z' ];

		foreach ( ValidEdtfStrings::all() as $value ) {
			yield [ 'invalid' . $value ];
			yield [ $value . 'invalid' ];
		}
	}

	/**
	 * In a separate process, since the peak memory of earlier tests would exceed the ceiling.
	 */
	#[RunInSeparateProcess]
	#[PreserveGlobalState( false )]
	#[DataProvider( 'deeplyNestedSetProvider' )]
	public function testRejectingDeeplyNestedSetTakesLittleMemory( string $deeplyNestedSet ): void {
		$memoryCeiling = memory_get_usage() + 10000000;

		$isValid = Validator::newInstance()->isValidEdtf( $deeplyNestedSet );

		$this->assertFalse( $isValid );
		$this->assertLessThan( $memoryCeiling, memory_get_peak_usage() );
	}

	public static function deeplyNestedSetProvider(): Generator {
		yield 'sets of all members' => [ str_repeat( '{', 3000 ) . '2000' . str_repeat( '}', 3000 ) ];
		yield 'sets of one member' => [ str_repeat( '[', 3000 ) . '2000' . str_repeat( ']', 3000 ) ];
		yield 'set ranges' => [ str_repeat( '{', 1000 ) . '2000' . str_repeat( '..2001}', 1000 ) ];
	}

}
