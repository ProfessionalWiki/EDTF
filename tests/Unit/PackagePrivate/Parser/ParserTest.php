<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate\Parser;

use EDTF\Model\ExtDate;
use EDTF\Model\Interval;
use EDTF\Model\Season;
use EDTF\PackagePrivate\Parser\Parser;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @package EDTF\Tests\Unit
 */
#[CoversClass( Parser::class )]
class ParserTest extends TestCase {

	public function testCreatingEdtfObjects(): void {
		$parser = new Parser();
		$this->assertInstanceOf( ExtDate::class, $parser->createEdtf( '2016-03-01' ) );
		$this->assertInstanceOf( Interval::class, $parser->createEdtf( '2016/2019' ) );
	}

	#[DataProvider( 'seasonYearProvider' )]
	public function testSeasonYearReadsItsUnspecifiedDigitsAsZero( string $edtf, int $year ): void {
		$season = ( new Parser() )->createEdtf( $edtf );

		$this->assertInstanceOf( Season::class, $season );
		$this->assertSame( $year, $season->getYear() );
	}

	/**
	 * @return iterable<array{string, int}>
	 */
	public static function seasonYearProvider(): iterable {
		yield 'year without X' => [ '2001-21', 2001 ];
		yield 'fully unspecified year' => [ 'XXXX-21', 0 ];
	}

	#[DataProvider( 'dateYearProvider' )]
	public function testDateYearReadsItsUnspecifiedDigitsAsZero( string $edtf, int $year ): void {
		$date = ( new Parser() )->createEdtf( $edtf );

		$this->assertInstanceOf( ExtDate::class, $date );
		$this->assertSame( $year, $date->getYear() );
	}

	/**
	 * @return iterable<array{string, int}>
	 */
	public static function dateYearProvider(): iterable {
		yield 'year with unspecified last digits, before a month' => [ '19XX-12', 1900 ];
		yield 'fully unspecified year' => [ 'XXXX', 0 ];
		yield 'fully unspecified year and month' => [ 'XXXX-XX', 0 ];
		yield 'fully unspecified year and month and day' => [ 'XXXX-XX-XX', 0 ];
		yield 'fully unspecified year before a month in the first ten' => [ 'XXXX-0X', 0 ];
		yield 'fully unspecified year before a month in the second ten' => [ 'XXXX-1X', 0 ];
		yield 'fully unspecified year before a month' => [ 'XXXX-12', 0 ];
		yield 'fully unspecified year before a month and day' => [ 'XXXX-12-25', 0 ];
	}

	#[DataProvider( 'invalidEdtfProvider' )]
	public function testInvalidEdtfIsRejectedWithItsMessage( string $input, string $message ): void {
		$this->assertSame( $message, $this->rejectionMessageFor( $input ) );
	}

	/**
	 * @return iterable<array{string, string}>
	 */
	public static function invalidEdtfProvider(): iterable {
		yield 'empty string' => [ '', "Can't create EDTF from empty string" ];
		yield 'line break' => [ "2000\n", 'EDTF cannot contain line breaks or tabs' ];
		yield 'tab' => [ "\t2000", 'EDTF cannot contain line breaks or tabs' ];
		yield 'leading space' => [ ' {2000}', 'EDTF cannot contain spaces' ];
		yield 'narrow no-break space' => [ "2000\u{202F}", 'EDTF cannot contain spaces' ];
		yield 'no date' => [ 'foo', 'Invalid edtf format foo' ];
		yield 'lower case X' => [ '196x', 'In 196x, letters need to be upper case' ];
		yield 'lower case T' => [ '1985-04-12t23:20:30', 'In 1985-04-12t23:20:30, letters need to be upper case' ];
		yield 'date with two problems, one line each' => [
			'1950S0-06',
			"In 1950S0-06, only a plain year such as 1950 can have significant digits\n"
				. 'In 1950S0-06, the number of significant digits needs to be at least 1'
		];
		yield 'two /' => [ '2000/2001/2002', 'Intervals can contain / only once' ];
		yield 'interval without a normal side' => [ '../..', 'Interval needs to have one normal side' ];
		yield 'interval ending before it starts' => [
			'2001/2000',
			'The start date of an interval cannot be after its end date'
		];
		yield 'interval side of only ?' => [ '2000/?', 'In ?, the date needs a year such as 1985 or XXXX' ];
		yield 'interval side with a time' => [ '2000-01-01T10:00:00/2001', 'Interval sides cannot have a time' ];
		yield 'interval side with significant digits' => [
			'1950S2/2000',
			'Interval sides cannot have significant digits'
		];
		yield 'set as an interval side' => [ '{2000}/{2001}', 'Invalid edtf format {2000}' ];
		yield 'word as an interval side' => [ '2004/open', 'Invalid edtf format open' ];
		yield 'set opening bracket after a date' => [ '2000{', "Can't create Set from '2000{' input" ];
		yield 'set starting with [ and ending with }' => [
			'[2000}',
			'In [2000}, a set that starts with [ needs to end with ]'
		];
		yield 'set without its closing bracket' => [
			'{2000',
			'In {2000, a set that starts with { needs to end with }'
		];
		yield 'set without members' => [ '{}', 'Sets cannot be empty' ];
		yield 'empty set member' => [ '{2000,}', 'Set members cannot be empty' ];
		yield 'interval in a set' => [ '{2000/2001}', 'Sets can only contain dates (without time) and seasons' ];
		yield 'interval in a one-of set' => [
			'[2000/2001]',
			'Sets can only contain dates (without time) and seasons'
		];
		yield 'set in a set' => [ '{[2000..2001]}', 'Sets can only contain dates (without time) and seasons' ];
		yield 'set range ending before it starts' => [
			'{2001..2000}',
			'The start date of a set range cannot be after its end date'
		];
		yield 'set range with unspecified digits' => [
			'{1980..198X}',
			'Dates in set ranges cannot have unspecified digits'
		];
		yield 'set range with two ..' => [ '{2000..2001..2002}', 'Set members can contain .. only once' ];
		yield 'set member open at both ends' => [ '{..2000..}', 'Set members can contain .. only once' ];
		yield 'set member of only ..' => [ '{..}', 'Invalid set element' ];
		yield 'open start after the first member' => [
			'[1000,..2000]',
			'Only the first member of a set can have .. at its start'
		];
		yield 'open end before the last member' => [
			'[1985..,1990]',
			'Only the last member of a set can have .. at its end'
		];
		yield 'set range with significant digits' => [
			'{1950S2..1990}',
			'Dates in set ranges cannot have significant digits'
		];
		yield 'set range starting with an interval' => [ '{1985/1986..1990}', 'Ranges in sets can only contain dates' ];
		yield 'set range starting with a season' => [ '{1980-25..1981}', 'Ranges in sets can only contain dates' ];
		yield 'set range ending with a season' => [ '{2000..2001-27}', 'Ranges in sets can only contain dates' ];
		yield 'set range with an uncertain date' => [ '{2000?..2001}', 'Dates in set ranges cannot be uncertain' ];
		yield 'set range with an approximate date' => [ '{2000~..2001-02}', 'Dates in set ranges cannot be approximate' ];
		yield 'set range with an uncertain and approximate date' => [
			'{2000%..2000-02}',
			'Dates in set ranges cannot be uncertain'
		];
	}

	public function testVeryLongYearAtSetRangeEndGetsTheYearError(): void {
		// Twice PCRE's default backtrack limit, which a regex splitting the member at .. would run into
		$year = str_repeat( '1', 2_000_000 );

		$this->assertStringEndsWith(
			', a year needs four digits and no Y, such as 0985, or a Y if it is after 9999 or before -9999',
			$this->rejectionMessageFor( "[1985..$year]" )
		);
	}

	private function rejectionMessageFor( string $input ): string {
		try {
			( new Parser() )->createEdtf( $input );
		} catch ( InvalidArgumentException $exception ) {
			return $exception->getMessage();
		}

		$this->fail( 'The input is accepted' );
	}

	#[DataProvider( 'setOpenMiddlePrecisionMismatch' )]
	public function testThrowExceptionWhenCreatingOpenMiddleSetWithPrecisionMismatch( string $invalidOpenMiddleSet ): void {
		$parser = new Parser();
		$this->expectException( InvalidArgumentException::class );
		$this->expectExceptionMessage( 'The precision of dates in a set range needs to be the same' );
		$parser->createEdtf( $invalidOpenMiddleSet );
	}

	/**
	 * @return array<array{string}>
	 */
	public static function setOpenMiddlePrecisionMismatch(): array {
		return [
			[ '{1990..1991-02}' ],
			[ '{1990..1991-02-25}' ],
			[ '{1990-01..1991}' ],
			[ '{1990-01..1991-02-10}' ],
			[ '{1990-01-02..2005}' ],
			[ '{1990-01-20..2000-02}' ]
		];
	}

	#[DataProvider( 'provideCombinedUncertainAndApproximateQualifiers' )]
	public function testThrowExceptionWhenUsedCombinedUncertainAndApproximateQualifiers( string $combinedUncertainAndApproximate ): void {
		$parser = new Parser();
		$this->expectException( InvalidArgumentException::class );
		$this->expectExceptionMessage( 'Invalid edtf format ' . $combinedUncertainAndApproximate );
		$parser->createEdtf( $combinedUncertainAndApproximate );
	}

	/**
	 * @return array<array{string}>
	 */
	public static function provideCombinedUncertainAndApproximateQualifiers(): array {
		return [
			[ '1990?~' ],
			[ '1990~?' ],
			[ '?~1990' ],
			[ '~?1990' ],
			[ '1990-02~?' ],
			[ '1990-?~02' ],
			[ '1990-?~02~?-03' ],
			[ '1990-02-~?03' ],
			[ '1990-02-03?~' ],
		];
	}
}
