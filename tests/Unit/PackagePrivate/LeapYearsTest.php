<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate;

use EDTF\PackagePrivate\LeapYears;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( LeapYears::class )]
class LeapYearsTest extends TestCase {

	/**
	 * @param int[] $leapYears
	 */
	#[DataProvider( 'yearDigitsAllowingLeapYearsProvider' )]
	public function testEarliestAndLatestAreTheFirstAndLastLeapYearsTheDigitsAllow(
		int $yearWithZeros,
		int $yearWithNines,
		array $leapYears
	): void {
		$this->assertSame( $leapYears, LeapYears::earliestAndLatest( $yearWithZeros, $yearWithNines ) );
	}

	/**
	 * @return iterable<array{int, int, int[]}>
	 */
	public static function yearDigitsAllowingLeapYearsProvider(): iterable {
		yield 'unspecified last digit, 199X' => [ 1990, 1999, [ 1992, 1996 ] ];
		yield 'unspecified tens digit, 19X4' => [ 1904, 1994, [ 1904, 1984 ] ];
		yield 'unspecified tens digit, 19X6' => [ 1906, 1996, [ 1916, 1996 ] ];
		yield 'unspecified century and tens digit, 1XX4' => [ 1004, 1994, [ 1004, 1984 ] ];
		yield 'unspecified century, 1X00' => [ 1000, 1900, [ 1200, 1600 ] ];
		yield 'fully unspecified year, XXXX' => [ 0, 9999, [ 0, 9996 ] ];
		yield 'negative year, -199X' => [ -1990, -1999, [ -1996, -1992 ] ];
		yield 'year with more than four digits, 1XXX4' => [ 10004, 19994, [ 10004, 19984 ] ];
	}

	#[DataProvider( 'yearDigitsAllowingNoLeapYearProvider' )]
	public function testDigitsAllowingNoLeapYearGiveNone( int $yearWithZeros, int $yearWithNines ): void {
		$this->assertSame( [], LeapYears::earliestAndLatest( $yearWithZeros, $yearWithNines ) );
	}

	/**
	 * @return iterable<array{int, int}>
	 */
	public static function yearDigitsAllowingNoLeapYearProvider(): iterable {
		yield 'years ending in 1 of a century whose year 00 is a leap year, 20X1' => [ 2001, 2091 ];
		yield 'century year that is not a leap year, 1900' => [ 1900, 1900 ];
	}

}
