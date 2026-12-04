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

	public static function dayProvider(): iterable {
		yield 'Unix epoch' => [ 1970, 1, 1, '1970-01-01' ];
		yield 'day before the Unix epoch' => [ 1969, 12, 31, '1969-12-31' ];
		yield 'day in a common year' => [ 1985, 4, 12, '1985-04-12' ];
		yield 'leap day ending a 400-year cycle' => [ 2000, 2, 29, '2000-02-29' ];
		yield 'day starting a 400-year cycle' => [ 2000, 3, 1, '2000-03-01' ];
		yield 'leap day of year 0' => [ 0, 2, 29, '0000-02-29' ];
		yield 'day starting year 0' => [ 0, 1, 1, '0000-01-01' ];
		yield 'day ending year -1' => [ -1, 12, 31, '-0001-12-31' ];
		yield 'leap day of a negative year' => [ -400, 2, 29, '-0400-02-29' ];
		yield 'day starting a negative 400-year cycle' => [ -400, 3, 1, '-0400-03-01' ];
		yield 'day ending the latest year the parser accepts' => [ 9999999999, 12, 31, '+9999999999-12-31' ];
		yield 'day starting the earliest year the parser accepts' => [ -9999999999, 1, 1, '-9999999999-01-01' ];
	}

}
