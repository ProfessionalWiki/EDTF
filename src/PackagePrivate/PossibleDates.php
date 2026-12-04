<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate;

/**
 * The real dates among the years, months and days that a date's digits allow
 *
 * @internal
 */
final class PossibleDates {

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
	 * When the digits allow no real date, as unspecified digits that contradict the date's numbers can, every month and
	 * day they allow counts as possible.
	 *
	 * @param int[] $months
	 * @param int[] $days Earliest first
	 */
	public function __construct(
		private readonly int $yearWithZeros,
		private readonly int $yearWithNines,
		array $months,
		array $days
	) {
		$years = $this->years();

		foreach ( $months as $month ) {
			$this->addDays( $years, $month, self::daysUpTo( Calendar::DAYS_IN_MONTH_OF_COMMON_YEAR[$month], $days ) );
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
	 * For 29 February, some year the digits allow needs to be a leap year
	 *
	 * @param int[] $months
	 */
	public static function someMonthHasDay( array $months, int $day, int $yearWithZeros, int $yearWithNines ): bool {
		foreach ( $months as $month ) {
			if ( $day <= Calendar::DAYS_IN_MONTH_OF_COMMON_YEAR[$month] ) {
				return true;
			}
		}

		return $day === 29 && in_array( 2, $months, true )
			&& LeapYears::earliestAndLatest( $yearWithZeros, $yearWithNines ) !== [];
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
