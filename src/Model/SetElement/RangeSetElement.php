<?php

declare( strict_types = 1 );

namespace EDTF\Model\SetElement;

use EDTF\Model\ExtDate;
use EDTF\Model\Set;
use EDTF\Model\SetElement;
use EDTF\PackagePrivate\Calendar;
use Generator;
use InvalidArgumentException;
use LogicException;
use OverflowException;
use Override;

/**
 * 2011..2042
 */
class RangeSetElement implements SetElement {

	private readonly ExtDate $start;
	private readonly ExtDate $end;

	/**
	 * @var array{int, int, int} The year, month and day of the first day in the range
	 */
	private readonly array $first;

	/**
	 * @var array{int, int, int} The year, month and day of the last day in the range
	 */
	private readonly array $last;

	public function __construct( ExtDate $start, ExtDate $end ) {
		$this->assertIsNotQualified( $start );
		$this->assertIsNotQualified( $end );

		if ( $start->unspecified() || $end->unspecified() ) {
			throw new InvalidArgumentException( 'Dates in set ranges cannot have unspecified digits' );
		}

		if ( $start->precision() !== $end->precision() ) {
			throw new InvalidArgumentException( 'The precision of dates in a set range needs to be the same' );
		}

		$startYear = $start->getYear();
		$endYear = $end->getYear();

		if ( $startYear === null || $endYear === null ) {
			throw new InvalidArgumentException( 'Dates in a set range need a known year' );
		}

		if ( self::hasDayWithoutMonth( $start ) || self::hasDayWithoutMonth( $end ) ) {
			throw new InvalidArgumentException( 'Days in a set range need a known month' );
		}

		$endMonth = $end->getMonth() ?? 12;
		$first = [ $startYear, $start->getMonth() ?? 1, $start->getDay() ?? 1 ];
		$last = [ $endYear, $endMonth, $end->getDay() ?? Calendar::daysInMonth( $endYear, $endMonth ) ];

		if ( $first > $last ) {
			throw new InvalidArgumentException( 'The start date of a set range cannot be after its end date' );
		}

		$this->start = $start;
		$this->end = $end;
		$this->first = $first;
		$this->last = $last;
	}

	private function assertIsNotQualified( ExtDate $date ): void {
		if ( $date->isUncertain() ) {
			throw new InvalidArgumentException( 'Dates in set ranges cannot be uncertain' );
		}

		if ( $date->isApproximate() ) {
			throw new InvalidArgumentException( 'Dates in set ranges cannot be approximate' );
		}
	}

	private static function hasDayWithoutMonth( ExtDate $date ): bool {
		return $date->getDay() !== null && $date->getMonth() === null;
	}

	public function getStart(): ExtDate {
		return $this->start;
	}

	public function getEnd(): ExtDate {
		return $this->end;
	}

	/**
	 * @return array<int, ExtDate>
	 */
	#[Override]
	public function getAllDates(): array {
		$dates = [];

		foreach ( $this->datesByPrecision() as $date ) {
			if ( count( $dates ) === Set::MAX_DATES ) {
				throw new OverflowException( 'A set range can list at most ' . Set::MAX_DATES . ' dates' );
			}

			$dates[] = $date;
		}

		return $dates;
	}

	/**
	 * @return Generator<int, ExtDate>
	 */
	private function datesByPrecision(): Generator {
		return match ( $this->start->precision() ) {
			ExtDate::PRECISION_YEAR => $this->years(),
			ExtDate::PRECISION_MONTH => $this->months(),
			ExtDate::PRECISION_DAY => $this->days(),
			default => throw new LogicException(),
		};
	}

	/**
	 * @return Generator<int, ExtDate>
	 */
	private function years(): Generator {
		foreach ( $this->yearNumbers() as $year ) {
			yield new ExtDate( $year );
		}
	}

	/**
	 * Counting past the end year, which can be PHP_INT_MAX, would turn the year into a float
	 *
	 * @return Generator<int, int>
	 */
	private function yearNumbers(): Generator {
		$year = $this->first[0];
		yield $year;

		while ( $year < $this->last[0] ) {
			yield ++$year;
		}
	}

	/**
	 * @return Generator<int, ExtDate>
	 */
	private function months(): Generator {
		foreach ( $this->yearsAndMonths() as $year => $month ) {
			yield new ExtDate( $year, $month );
		}
	}

	/**
	 * @return Generator<int, int> The months of the range, keyed by their year
	 */
	private function yearsAndMonths(): Generator {
		[ $firstYear, $firstMonth ] = $this->first;
		[ $lastYear, $lastMonth ] = $this->last;

		foreach ( $this->yearNumbers() as $year ) {
			$fromMonth = $year === $firstYear ? $firstMonth : 1;
			$toMonth = $year === $lastYear ? $lastMonth : 12;

			for ( $month = $fromMonth; $month <= $toMonth; $month++ ) {
				yield $year => $month;
			}
		}
	}

	/**
	 * @return Generator<int, ExtDate>
	 */
	private function days(): Generator {
		[ $firstYear, $firstMonth, $firstDay ] = $this->first;
		[ $lastYear, $lastMonth, $lastDay ] = $this->last;

		foreach ( $this->yearsAndMonths() as $year => $month ) {
			$fromDay = $year === $firstYear && $month === $firstMonth ? $firstDay : 1;
			$toDay = $year === $lastYear && $month === $lastMonth ? $lastDay : Calendar::daysInMonth( $year, $month );

			for ( $day = $fromDay; $day <= $toDay; $day++ ) {
				yield new ExtDate( $year, $month, $day );
			}
		}
	}

	#[Override]
	public function getMinAsUnixTimestamp(): int {
		return $this->start->getMin();
	}

	#[Override]
	public function getMaxAsUnixTimestamp(): int {
		return $this->end->getMax();
	}
}
