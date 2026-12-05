<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate;

use EDTF\PackagePrivate\PossibleDates;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( PossibleDates::class )]
class PossibleDatesTest extends TestCase {

	/**
	 * @param int[] $months
	 * @param int[] $days
	 * @param int[] $earliest
	 * @param int[] $latest
	 */
	#[DataProvider( 'earliestAndLatestProvider' )]
	public function testEarliestAndLatestAreTheFirstAndLastPossibleDates(
		int $yearWithZeros,
		int $yearWithNines,
		array $months,
		array $days,
		array $earliest,
		array $latest
	): void {
		$dates = new PossibleDates( $yearWithZeros, $yearWithNines, $months, $days );

		$this->assertSame( [ $earliest, $latest ], [ $dates->earliest(), $dates->latest() ] );
	}

	/**
	 * @return iterable<array{int, int, int[], int[], int[], int[]}>
	 */
	public static function earliestAndLatestProvider(): iterable {
		yield 'days that the month between the others lacks' => [
			1985, 1985, [ 1, 2, 3 ], [ 30, 31 ], [ 1985, 1, 30 ], [ 1985, 3, 31 ]
		];
		yield 'negative years, -199X' => [ -1990, -1999, [ 1 ], [ 1 ], [ -1999, 1, 1 ], [ -1990, 1, 1 ] ];
		yield 'leap day, 199X-02-29' => [ 1990, 1999, [ 2 ], [ 29 ], [ 1992, 2, 29 ], [ 1996, 2, 29 ] ];
		yield 'digits that allow no real date, 2001-02-3X' => [
			2001, 2001, [ 2 ], [ 30, 31 ], [ 2001, 2, 30 ], [ 2001, 2, 31 ]
		];
	}

	public function testLeapDayIsPossibleWithTheOtherDaysOfFebruaryInALeapYear(): void {
		$dates = new PossibleDates( 2000, 2000, [ 2 ], range( 20, 29 ) );

		$this->assertSame( range( 20, 29 ), $dates->daysOf( 2 ) );
	}

	public function testLeapDayIsNotPossibleInACommonYear(): void {
		$dates = new PossibleDates( 2001, 2001, [ 2 ], range( 20, 29 ) );

		$this->assertSame( range( 20, 28 ), $dates->daysOf( 2 ) );
	}

	public function testLeapDayIsNotPossibleOutsideFebruary(): void {
		$dates = new PossibleDates( 2000, 2000, [ 10 ], [ 29 ] );

		$this->assertSame( [ 10 ], $dates->months() );
	}

	public function testDigitsAllowingNoRealDateLeaveEveryDayTheyAllowPossible(): void {
		$dates = new PossibleDates( 2001, 2001, [ 2 ], [ 30, 31 ] );

		$this->assertSame( [ 30, 31 ], $dates->daysOf( 2 ) );
	}

	/**
	 * @param int[] $months
	 */
	#[DataProvider( 'monthsWithTheDayProvider' )]
	public function testSomeMonthHasTheDay( array $months, int $day, int $yearWithZeros, int $yearWithNines ): void {
		$this->assertTrue( PossibleDates::someMonthHasDay( $months, $day, $yearWithZeros, $yearWithNines ) );
	}

	/**
	 * @return iterable<array{int[], int, int, int}>
	 */
	public static function monthsWithTheDayProvider(): iterable {
		yield 'one of the months has the 31st' => [ [ 4, 5, 6 ], 31, 2001, 2001 ];
		yield 'the 29th of February, in years that include a leap year' => [ [ 2 ], 29, 1990, 1999 ];
	}

	/**
	 * @param int[] $months
	 */
	#[DataProvider( 'monthsWithoutTheDayProvider' )]
	public function testNoMonthHasTheDay( array $months, int $day, int $yearWithZeros, int $yearWithNines ): void {
		$this->assertFalse( PossibleDates::someMonthHasDay( $months, $day, $yearWithZeros, $yearWithNines ) );
	}

	/**
	 * @return iterable<array{int[], int, int, int}>
	 */
	public static function monthsWithoutTheDayProvider(): iterable {
		yield 'the 30th of February, in a leap year' => [ [ 2 ], 30, 2000, 2000 ];
		yield 'the 29th of February, in years without a leap year' => [ [ 2 ], 29, 1901, 1991 ];
	}

}
