<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate;

/**
 * The real dates among the years, months and days that a date's digits allow
 *
 * @internal
 */
class PossibleDates {

	/**
	 * The days a month has in every year, so without 29 February
	 */
	private const DAYS_IN_MONTH = [
		1 => 31, 2 => 28, 3 => 31, 4 => 30, 5 => 31, 6 => 30, 7 => 31, 8 => 31, 9 => 30, 10 => 31, 11 => 30, 12 => 31
	];

	private int $yearWithZeros;
	private int $yearWithNines;

	/**
	 * @var int[] Year, month and day
	 */
	private array $earliest = [];

	/**
	 * @var int[] Year, month and day
	 */
	private array $latest = [];

	/**
	 * @var array<int, array<int, int>> The days of each month, both keyed by their number
	 */
	private array $daysByMonth = [];

	/**
	 * When the digits allow no real date, as in 2000-04-31, every month and day they allow counts as possible.
	 *
	 * @param int[] $months
	 * @param int[] $days Earliest first
	 */
	public function __construct( int $yearWithZeros, int $yearWithNines, array $months, array $days ) {
		$this->yearWithZeros = $yearWithZeros;
		$this->yearWithNines = $yearWithNines;

		$years = $this->years();

		foreach ( $months as $month ) {
			$this->addDays( $years, $month, self::daysUpTo( self::DAYS_IN_MONTH[$month] ?? 0, $days ) );
		}

		if ( in_array( 2, $months, true ) && in_array( 29, $days, true ) ) {
			$this->addDays( $this->leapYears(), 2, [ 29 ] );
		}

		if ( $this->earliest === [] ) {
			foreach ( $months as $month ) {
				$this->addDays( $years, $month, $days );
			}
		}
	}

	/**
	 * @return int[]
	 */
	private function years(): array {
		return [ min( $this->yearWithZeros, $this->yearWithNines ), max( $this->yearWithZeros, $this->yearWithNines ) ];
	}

	/**
	 * @param int[] $days Earliest first
	 *
	 * @return int[]
	 */
	private static function daysUpTo( int $lastDay, array $days ): array {
		$count = count( $days );

		while ( $count > 0 && $days[$count - 1] > $lastDay ) {
			$count--;
		}

		return array_slice( $days, 0, $count );
	}

	/**
	 * @param int[] $years The earliest and the latest year the month has the days in, or none
	 * @param int[] $days Earliest first
	 */
	private function addDays( array $years, int $month, array $days ): void {
		if ( $years === [] || $days === [] ) {
			return;
		}

		$earliest = [ $years[0], $month, $days[0] ];
		$latest = [ $years[1], $month, $days[count( $days ) - 1] ];

		if ( $this->earliest === [] || $earliest < $this->earliest ) {
			$this->earliest = $earliest;
		}

		if ( $latest > $this->latest ) {
			$this->latest = $latest;
		}

		$this->daysByMonth[$month] = ( $this->daysByMonth[$month] ?? [] ) + array_combine( $days, $days );
	}

	/**
	 * @return int[] The earliest and the latest leap year, or none
	 */
	private function leapYears(): array {
		return LeapYears::earliestAndLatest( $this->yearWithZeros, $this->yearWithNines );
	}

	/**
	 * @return int[] The year, month and day of the earliest possible date
	 */
	public function earliest(): array {
		return $this->earliest;
	}

	/**
	 * @return int[] The year, month and day of the latest possible date
	 */
	public function latest(): array {
		return $this->latest;
	}

	/**
	 * @return int[] Earliest first
	 */
	public function months(): array {
		return self::ascending( array_keys( $this->daysByMonth ) );
	}

	/**
	 * @return int[] Earliest first
	 */
	public function days(): array {
		return self::ascending( array_replace( [], ...$this->daysByMonth ) );
	}

	/**
	 * @return int[] Earliest first
	 */
	public function daysOf( int $month ): array {
		return self::ascending( $this->daysByMonth[$month] ?? [] );
	}

	/**
	 * @param int[] $numbers
	 *
	 * @return int[]
	 */
	private static function ascending( array $numbers ): array {
		sort( $numbers );

		return $numbers;
	}

}
