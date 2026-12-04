<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate;

/**
 * @internal
 */
final class LeapYears {

	/**
	 * Whether a year is a leap year depends only on its last four digits, since 10000 is a multiple of 400
	 */
	private const CYCLE = 10000;

	/**
	 * @return int[] The earliest and the latest leap year that a year's digits allow, given the year with its
	 * unspecified digits read as 0 and as 9, or none when its digits allow no leap year
	 */
	public static function earliestAndLatest( int $yearWithZeros, int $yearWithNines ): array {
		$inCycle = self::earliestAndLatestInCycle(
			abs( $yearWithZeros % self::CYCLE ),
			abs( $yearWithNines % self::CYCLE )
		);

		if ( $inCycle === [] ) {
			return [];
		}

		if ( $yearWithNines < 0 ) {
			return [
				self::withLastFourDigitsAsZero( $yearWithNines ) - $inCycle[1],
				self::withLastFourDigitsAsZero( $yearWithZeros ) - $inCycle[0]
			];
		}

		return [
			self::withLastFourDigitsAsZero( $yearWithZeros ) + $inCycle[0],
			self::withLastFourDigitsAsZero( $yearWithNines ) + $inCycle[1]
		];
	}

	/**
	 * A year of the cycle is a leap year when its last two digits are a multiple of 4 other than 00, or are 00 and
	 * its first two digits are a multiple of 4
	 *
	 * @return int[]
	 */
	private static function earliestAndLatestInCycle( int $withZeros, int $withNines ): array {
		$earliestCentury = intdiv( $withZeros, 100 );
		$latestCentury = intdiv( $withNines, 100 );
		$yearsOfCentury = self::twoDigitNumbers( $withZeros % 100, $withNines % 100 );
		$leapYearsOfCentury = array_filter( $yearsOfCentury, static fn ( int $year ): bool => $year !== 0 && $year % 4 === 0 );
		$leapYears = [];

		if ( $leapYearsOfCentury !== [] ) {
			$leapYears[] = 100 * $earliestCentury + min( $leapYearsOfCentury );
			$leapYears[] = 100 * $latestCentury + max( $leapYearsOfCentury );
		}

		if ( in_array( 0, $yearsOfCentury, true ) ) {
			foreach ( self::twoDigitNumbers( $earliestCentury, $latestCentury ) as $century ) {
				if ( $century % 4 === 0 ) {
					$leapYears[] = 100 * $century;
				}
			}
		}

		return $leapYears === [] ? [] : [ min( $leapYears ), max( $leapYears ) ];
	}

	/**
	 * @return int[] The numbers from 0 to 99 with the digits the two readings share, and any digit where they differ
	 */
	private static function twoDigitNumbers( int $withZeros, int $withNines ): array {
		$numbers = [];

		foreach ( self::digits( intdiv( $withZeros, 10 ), intdiv( $withNines, 10 ) ) as $tens ) {
			foreach ( self::digits( $withZeros % 10, $withNines % 10 ) as $ones ) {
				$numbers[] = 10 * $tens + $ones;
			}
		}

		return $numbers;
	}

	/**
	 * @return int[]
	 */
	private static function digits( int $withZero, int $withNine ): array {
		return $withZero === $withNine ? [ $withZero ] : range( 0, 9 );
	}

	private static function withLastFourDigitsAsZero( int $year ): int {
		return $year - $year % self::CYCLE;
	}

}
