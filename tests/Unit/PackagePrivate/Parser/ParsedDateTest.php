<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate\Parser;

use EDTF\PackagePrivate\Parser\ParsedDate;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( ParsedDate::class )]
class ParsedDateTest extends TestCase {

	private function parse( string $date ): ParsedDate {
		return ParsedDate::fromString( $date ) ?? $this->fail( "$date does not match the regex" );
	}

	public function testStringThatDoesNotMatchTheRegexIsNoDate(): void {
		$this->assertNull( ParsedDate::fromString( 'foo' ) );
	}

	#[DataProvider( 'seasonProvider' )]
	public function testSeasonIsTheNumberAfterTheYearAbove12WithoutADay( string $date, ?int $season ): void {
		$this->assertSame( $season, $this->parse( $date )->season() );
	}

	/**
	 * @return iterable<array{string, int|null}>
	 */
	public static function seasonProvider(): iterable {
		yield 'season' => [ '2001-21', 21 ];
		yield 'number above 12 that is no season' => [ '2001-13', 13 ];
		yield 'month' => [ '2001-12', null ];
		yield 'month with X' => [ '2001-1X', null ];
		yield 'number above 12 with a day' => [ '2001-21-01', null ];
		yield 'year' => [ '2001', null ];
	}

	#[DataProvider( 'yearProvider' )]
	public function testYearReadsXAsZero( string $date, ?int $year ): void {
		$this->assertSame( $year, $this->parse( $date )->yearWithUnspecifiedDigitsAsZero() );
	}

	/**
	 * @return iterable<array{string, int|null}>
	 */
	public static function yearProvider(): iterable {
		yield 'X digits' => [ '19XX', 1900 ];
		yield 'negative' => [ '-0044', -44 ];
		yield 'exponential' => [ 'Y-17E7', -170000000 ];
		yield 'only X' => [ 'XXXX', null ];
	}

	#[DataProvider( 'monthProvider' )]
	public function testMonthReadsXAsZero( string $date, ?int $month ): void {
		$this->assertSame( $month, $this->parse( $date )->monthWithUnspecifiedDigitsAsZero() );
	}

	/**
	 * @return iterable<array{string, int|null}>
	 */
	public static function monthProvider(): iterable {
		yield 'month' => [ '1985-04', 4 ];
		yield 'X digit' => [ '1985-1X', 10 ];
		yield 'only X' => [ '1985-XX', null ];
		yield 'no month' => [ '1985', null ];
	}

	#[DataProvider( 'dayProvider' )]
	public function testDayReadsXAsZero( string $date, ?int $day ): void {
		$this->assertSame( $day, $this->parse( $date )->dayWithUnspecifiedDigitsAsZero() );
	}

	/**
	 * @return iterable<array{string, int|null}>
	 */
	public static function dayProvider(): iterable {
		yield 'day' => [ '1985-04-12', 12 ];
		yield 'X digit' => [ '1985-04-X1', 1 ];
		yield 'only X' => [ '1985-04-XX', null ];
		yield 'no day' => [ '1985-04', null ];
	}

	#[DataProvider( 'yearDigitsProvider' )]
	public function testYearDigitsLeaveOutTheSign( string $date, string $digits ): void {
		$this->assertSame( $digits, $this->parse( $date )->yearDigits() );
	}

	/**
	 * @return iterable<array{string, string}>
	 */
	public static function yearDigitsProvider(): iterable {
		yield 'leading zeros' => [ '-0045', '0045' ];
		yield 'X digits' => [ '19XX', '19XX' ];
		yield 'exponential' => [ 'Y-17E7', '170000000' ];
		yield 'exponential year 0' => [ 'Y0E5', '0' ];
	}

	#[DataProvider( 'insignificantDigitsProvider' )]
	public function testYearHasInsignificantDigitsWhenItHasMoreDigitsThanSignificantOnes(
		string $date,
		bool $hasInsignificantDigits
	): void {
		$this->assertSame( $hasInsignificantDigits, $this->parse( $date )->yearHasInsignificantDigits() );
	}

	/**
	 * @return iterable<array{string, bool}>
	 */
	public static function insignificantDigitsProvider(): iterable {
		yield 'fewer significant digits' => [ '1950S2', true ];
		yield 'as many significant digits' => [ '1950S4', false ];
		yield 'as many significant digits as a negative year' => [ '-1950S4', false ];
		yield 'no significant digits' => [ '1950', false ];
		yield 'fewer significant digits in an exponential year' => [ 'Y17E7S5', true ];
		yield 'as many significant digits as an exponential year' => [ 'Y17E7S9', false ];
	}

	#[DataProvider( 'significantDigitMaskProvider' )]
	public function testSignificantDigitMaskHasXAfterTheSignificantDigits( string $date, string $mask ): void {
		$this->assertSame( $mask, $this->parse( $date )->significantDigitMask() );
	}

	/**
	 * @return iterable<array{string, string}>
	 */
	public static function significantDigitMaskProvider(): iterable {
		yield 'year' => [ '1950S2', '19XX' ];
		yield 'negative year' => [ '-1950S3', '-195X' ];
		yield 'exponential year' => [ 'Y17E7S3', '170XXXXXX' ];
	}

}
