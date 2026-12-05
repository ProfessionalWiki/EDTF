<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate\Parser;

use EDTF\PackagePrivate\Parser\ParsedDate;
use EDTF\PackagePrivate\Parser\ParserValidator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( ParserValidator::class )]
class ParserValidatorTest extends TestCase {

	/**
	 * @return string[]
	 */
	private function messagesFor( string $date ): array {
		$parsedDate = ParsedDate::fromString( $date ) ?? $this->fail( "$date does not match the regex" );

		return ( new ParserValidator() )->getMessages( $parsedDate );
	}

	#[DataProvider( 'validDateProvider' )]
	public function testValidDateHasNoMessages( string $date ): void {
		$this->assertSame( [], $this->messagesFor( $date ) );
	}

	/**
	 * @return iterable<array{string}>
	 */
	public static function validDateProvider(): iterable {
		yield 'date' => [ '1985-04-12' ];
		yield 'last season' => [ '2001-41' ];
		yield 'as many significant digits as the year has' => [ '1950S4' ];
		yield 'last day of a 30-day month' => [ '2000-04-30' ];
		yield 'day with X that a 30-day month has' => [ '2000-04-3X' ];
		yield 'one qualifier on the year and another on the month' => [ '2004?-~06' ];
	}

	#[DataProvider( 'problemProvider' )]
	public function testProblemGetsItsMessage( string $date, string $message ): void {
		$this->assertSame( [ $message ], $this->messagesFor( $date ) );
	}

	/**
	 * @return iterable<array{string, string}>
	 */
	public static function problemProvider(): iterable {
		yield 'no year' => [ '?', 'In ?, the date needs a year such as 1985 or XXXX' ];
		yield 'minus sign without a year' => [ '-', 'In -, the date needs a year such as 1985 or XXXX' ];
		yield 'plus sign' => [ '+1985', 'In +1985, a year cannot have a plus sign' ];
		yield 'three digits before a month' => [
			'985-04',
			'In 985-04, a year before a month or season needs four digits and no Y'
		];
		yield 'Y before a month' => [
			'Y19850-04',
			'In Y19850-04, a year before a month or season needs four digits and no Y'
		];
		yield 'three digits' => [
			'985',
			'In 985, a year needs four digits and no Y, such as 0985, or a Y if it is after 9999 or before -9999'
		];
		yield 'more than four digits without Y' => [
			'99999999999',
			'In 99999999999, a year needs four digits and no Y, such as 0985, or a Y if it is after 9999 or before -9999'
		];
		yield 'Y on a year with four digits' => [
			'Y9999',
			'In Y9999, a year needs four digits and no Y, such as 0985, or a Y if it is after 9999 or before -9999'
		];
		yield 'Y on a year with four digits, one of them X' => [
			'Y19XX',
			'In Y19XX, a year needs four digits and no Y, such as 0985, or a Y if it is after 9999 or before -9999'
		];
		yield 'Y with X' => [ 'YX0000', 'In YX0000, a year with Y cannot have X digits' ];
		yield 'Y with a leading zero' => [ 'Y010000', 'In Y010000, a year with Y cannot have a leading zero' ];
		yield 'exponent starting with 0' => [ 'Y1E0', 'In Y1E0, the exponent after E cannot start with 0' ];
		yield 'year 0 with a minus sign' => [ '-0000', 'In -0000, year 0 cannot have a minus sign' ];
		yield 'year out of range' => [
			'Y-9223372036854775808',
			'Year in Y-9223372036854775808 is out of range. '
				. 'Accepted years are between -9223372036854775807 and 9223372036854775807'
		];
		yield 'number between the months and the seasons' => [
			'2001-13',
			'In 2001-13, 13 is neither a month from 01 to 12 nor a season from 21 to 41'
		];
		yield 'qualified number between the months and the seasons' => [
			'2001-13?',
			'In 2001-13?, 13 is neither a month from 01 to 12 nor a season from 21 to 41'
		];
		yield 'number after the seasons' => [
			'2001-42',
			'In 2001-42, 42 is neither a month from 01 to 12 nor a season from 21 to 41'
		];
		yield 'qualified season' => [ '2001-21?', 'In 2001-21?, a season cannot be uncertain or approximate' ];
		yield 'day after a number that is not a month' => [
			'2000-13-01',
			'In 2000-13-01, a day can only follow a month from 01 to 12'
		];
		yield 'day not in its month' => [
			'1985-02-30',
			'Day in 1985-02-30 is not in any month and year its digits allow'
		];
		yield 'day with X that February does not have' => [
			'2004-02-3X',
			'Day in 2004-02-3X is not in any month and year its digits allow'
		];
		yield 'leap day in years whose digits allow no leap year' => [
			'19X1-02-29',
			'Day in 19X1-02-29 is not in any month and year its digits allow'
		];
		yield 'time after a date with X' => [
			'1985-04-1XT23:20:30',
			'In 1985-04-1XT23:20:30, a time can only follow a plain year-month-day date such as 1985-04-12'
		];
		yield 'significant digits on a month' => [
			'1950S2-06',
			'In 1950S2-06, only a plain year such as 1950 can have significant digits'
		];
		yield 'no significant digit' => [
			'1950S0',
			'In 1950S0, the number of significant digits needs to be at least 1'
		];
		yield 'no significant digit, written with two digits' => [
			'1950S00',
			'In 1950S00, the number of significant digits needs to be at least 1'
		];
		yield 'significant digits starting with 0' => [
			'1950S02',
			'In 1950S02, the number of significant digits cannot start with 0'
		];
		yield 'more significant digits than the year has' => [
			'1950S5',
			'In 1950S5, the number of significant digits needs to be at most 4, the number of digits in the year'
		];
		yield 'more significant digits than the exponential year has' => [
			'Y12E3S6',
			'In Y12E3S6, the number of significant digits needs to be at most 5, the number of digits in the year'
		];
		$significantDigitsAs309Nines = '1950S' . str_repeat( '9', 309 );
		yield 'number of significant digits written with 309 nines' => [
			$significantDigitsAs309Nines,
			"In $significantDigitsAs309Nines, the number of significant digits needs to be at most 4, "
				. 'the number of digits in the year'
		];
		yield 'significant digits allowing years out of range' => [
			'Y9E18S1',
			'In Y9E18S1, the significant digits allow years out of range. '
				. 'Accepted years are between -9223372036854775807 and 9223372036854775807'
		];
		yield 'uncertain and approximate year' => [
			'~2004?',
			'In ~2004?, more than one qualifier applies to the year; write ? and ~ together as %'
		];
		yield 'year qualified by itself and by the month' => [
			'~2004?-06?',
			'In ~2004?-06?, more than one qualifier applies to the year'
		];
		yield 'year qualified by the month and by the day' => [
			'2004-06?-11~',
			'In 2004-06?-11~, more than one qualifier applies to the year'
		];
		yield 'uncertain and approximate month' => [
			'2004-?06~',
			'In 2004-?06~, more than one qualifier applies to the month; write ? and ~ together as %'
		];
		yield 'two qualifiers on the day' => [
			'2004-06-~11%',
			'In 2004-06-~11%, more than one qualifier applies to the day'
		];
	}

	public function testYearProblemHidesTheOthers(): void {
		$this->assertSame(
			[ 'In 985-13, a year before a month or season needs four digits and no Y' ],
			$this->messagesFor( '985-13' )
		);
	}

	public function testDateWithSeveralProblemsGetsAMessageForEach(): void {
		$this->assertSame(
			[
				'In 1950S0-06, only a plain year such as 1950 can have significant digits',
				'In 1950S0-06, the number of significant digits needs to be at least 1'
			],
			$this->messagesFor( '1950S0-06' )
		);
	}

	public function testQualifierProblemIsLeftOutWhenTheDateHasAnother(): void {
		$this->assertSame(
			[ 'In ~2001-21?, a season cannot be uncertain or approximate' ],
			$this->messagesFor( '~2001-21?' )
		);
	}

}
