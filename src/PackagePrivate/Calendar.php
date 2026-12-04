<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate;

/**
 * The proleptic Gregorian calendar in UTC, with year 0 before year 1 and times as Unix timestamps
 *
 * @internal
 */
final class Calendar {

	public const DAYS_IN_MONTH_OF_COMMON_YEAR = [
		1 => 31, 2 => 28, 3 => 31, 4 => 30, 5 => 31, 6 => 30, 7 => 31, 8 => 31, 9 => 30, 10 => 31, 11 => 30, 12 => 31
	];

	private const SECONDS_PER_DAY = 86400;
	private const DAYS_PER_400_YEARS = 146097;
	private const DAYS_FROM_MARCH_OF_YEAR_0_TO_1970 = 719468;

	/**
	 * The year, month and day of the first and the last day whose every second has an int timestamp
	 */
	private const FIRST_DAY_IN_INT_RANGE = [ -292277022657, 1, 28 ];
	private const LAST_DAY_IN_INT_RANGE = [ 292277026596, 12, 3 ];

	public static function endOfDay( int $year, int $month, int $day ): int {
		return self::timestamp( $year, $month, $day, self::SECONDS_PER_DAY - 1 );
	}

	public static function startOfDay( int $year, int $month, int $day ): int {
		return self::timestamp( $year, $month, $day, 0 );
	}

	private static function timestamp( int $year, int $month, int $day, int $secondOfDay ): int {
		$date = [ $year, $month, $day ];

		if ( $date < self::FIRST_DAY_IN_INT_RANGE ) {
			return PHP_INT_MIN;
		}

		if ( $date > self::LAST_DAY_IN_INT_RANGE ) {
			return PHP_INT_MAX;
		}

		return self::daysSince1970( $year, $month, $day ) * self::SECONDS_PER_DAY + $secondOfDay;
	}

	/**
	 * Howard Hinnant's days_from_civil (https://howardhinnant.github.io/date_algorithms.html): counted from March,
	 * a year ends with its leap day, so every 400 years from March of year 0 have the same days
	 */
	private static function daysSince1970( int $year, int $month, int $day ): int {
		$yearFromMarch = $month <= 2 ? $year - 1 : $year;
		$cycle = intdiv( $yearFromMarch >= 0 ? $yearFromMarch : $yearFromMarch - 399, 400 );
		$yearOfCycle = $yearFromMarch - 400 * $cycle;
		$dayOfYear = intdiv( 153 * ( ( $month + 9 ) % 12 ) + 2, 5 ) + $day - 1;
		$dayOfCycle = 365 * $yearOfCycle + intdiv( $yearOfCycle, 4 ) - intdiv( $yearOfCycle, 100 ) + $dayOfYear;

		return self::DAYS_PER_400_YEARS * $cycle + $dayOfCycle - self::DAYS_FROM_MARCH_OF_YEAR_0_TO_1970;
	}

	public static function daysInMonth( int $year, int $month ): int {
		return $month === 2 && self::isLeapYear( $year ) ? 29 : self::DAYS_IN_MONTH_OF_COMMON_YEAR[$month];
	}

	private static function isLeapYear( int $year ): bool {
		return $year % 4 === 0 && ( $year % 100 !== 0 || $year % 400 === 0 );
	}

}
