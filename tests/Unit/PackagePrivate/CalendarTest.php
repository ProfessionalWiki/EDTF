<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate;

use EDTF\PackagePrivate\Calendar;
use EDTF\Tests\UtcTimestamp;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( Calendar::class )]
class CalendarTest extends TestCase {

	#[DataProvider( 'leapYearProvider' )]
	public function testFebruaryOfALeapYearHas29Days( int $year ): void {
		$this->assertSame( 29, Calendar::daysInMonth( $year, 2 ) );
	}

	/**
	 * @return iterable<array{int}>
	 */
	public static function leapYearProvider(): iterable {
		yield 'multiple of 4' => [ 1984 ];
		yield 'multiple of 400' => [ 2000 ];
		yield 'year 0' => [ 0 ];
		yield 'negative multiple of 4' => [ -4 ];
		yield 'negative multiple of 400' => [ -400 ];
	}

	#[DataProvider( 'commonYearProvider' )]
	public function testFebruaryOfACommonYearHas28Days( int $year ): void {
		$this->assertSame( 28, Calendar::daysInMonth( $year, 2 ) );
	}

	/**
	 * @return iterable<array{int}>
	 */
	public static function commonYearProvider(): iterable {
		yield 'not a multiple of 4' => [ 1985 ];
		yield 'multiple of 100 but not of 400' => [ 1900 ];
		yield 'negative year that is not a multiple of 4' => [ -1 ];
		yield 'negative multiple of 100 but not of 400' => [ -100 ];
	}

	#[DataProvider( 'monthLengthProvider' )]
	public function testMonthOtherThanFebruaryHasNoLeapDay( int $month, int $days ): void {
		$this->assertSame( $days, Calendar::daysInMonth( 1984, $month ) );
	}

	/**
	 * @return iterable<array{int, int}>
	 */
	public static function monthLengthProvider(): iterable {
		yield 'January' => [ 1, 31 ];
		yield 'April' => [ 4, 30 ];
	}

	#[DataProvider( 'dayProvider' )]
	public function testStartOfDayIsItsFirstSecondInUtc( int $year, int $month, int $day, string $date ): void {
		$this->assertSame( UtcTimestamp::of( $date ), Calendar::startOfDay( $year, $month, $day ) );
	}

	#[DataProvider( 'dayProvider' )]
	public function testEndOfDayIsItsLastSecondInUtc( int $year, int $month, int $day, string $date ): void {
		$this->assertSame( UtcTimestamp::of( $date . 'T23:59:59' ), Calendar::endOfDay( $year, $month, $day ) );
	}

	/**
	 * @return iterable<array{int, int, int, string}>
	 */
	public static function dayProvider(): iterable {
		yield 'Unix epoch' => [ 1970, 1, 1, '1970-01-01' ];
		yield 'day before the Unix epoch' => [ 1969, 12, 31, '1969-12-31' ];
		yield 'day in a common year' => [ 1985, 4, 12, '1985-04-12' ];
		yield 'leap day ending a 400-year cycle' => [ 2000, 2, 29, '2000-02-29' ];
		yield 'day starting a 400-year cycle' => [ 2000, 3, 1, '2000-03-01' ];
		yield 'day after February of a century year that is not a leap year' => [ 2100, 3, 1, '2100-03-01' ];
		yield 'leap day of year 0' => [ 0, 2, 29, '0000-02-29' ];
		yield 'day starting year 0' => [ 0, 1, 1, '0000-01-01' ];
		yield 'day ending year -1' => [ -1, 12, 31, '-0001-12-31' ];
		yield 'leap day of a negative year' => [ -400, 2, 29, '-0400-02-29' ];
		yield 'day starting a negative 400-year cycle' => [ -400, 3, 1, '-0400-03-01' ];
		yield 'last day whose every second has an int timestamp' => [ 292277026596, 12, 3, '+292277026596-12-03' ];
		yield 'first day whose every second has an int timestamp' => [ -292277022657, 1, 28, '-292277022657-01-28' ];
	}

	#[DataProvider( 'dayBeyondTheIntRangeProvider' )]
	public function testStartOfDayBeyondTheIntRangeIsClamped( int $year, int $month, int $day, int $limit ): void {
		$this->assertSame( $limit, Calendar::startOfDay( $year, $month, $day ) );
	}

	#[DataProvider( 'dayBeyondTheIntRangeProvider' )]
	public function testEndOfDayBeyondTheIntRangeIsClamped( int $year, int $month, int $day, int $limit ): void {
		$this->assertSame( $limit, Calendar::endOfDay( $year, $month, $day ) );
	}

	/**
	 * @return iterable<array{int, int, int, int}>
	 */
	public static function dayBeyondTheIntRangeProvider(): iterable {
		yield 'day of PHP_INT_MAX' => [ 292277026596, 12, 4, PHP_INT_MAX ];
		yield 'last day of the latest year an int holds' => [ PHP_INT_MAX, 12, 31, PHP_INT_MAX ];
		yield 'day of PHP_INT_MIN' => [ -292277022657, 1, 27, PHP_INT_MIN ];
		yield 'first day of the earliest year an int holds' => [ PHP_INT_MIN, 1, 1, PHP_INT_MIN ];
	}

}
