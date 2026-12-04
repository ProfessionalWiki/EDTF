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

/**
 * 2011..2042
 */
class RangeSetElement implements SetElement {

	private readonly ExtDate $start;
	private readonly ExtDate $end;

	public function __construct( ExtDate $start, ExtDate $end ) {
		$this->assertIsNotQualified( $start );
		$this->assertIsNotQualified( $end );

		if ( $start->unspecified() || $end->unspecified() ) {
			throw new InvalidArgumentException( 'Dates in set ranges cannot have unspecified digits' );
		}

		if ( $start->precision() !== $end->precision() ) {
			throw new InvalidArgumentException( 'The precision of dates in a set range needs to be the same' );
		}

		if ( $start->getYear() === null || $end->getYear() === null ) {
			throw new InvalidArgumentException( 'Dates in a set range need a known year' );
		}

		// TODO: refactor to earlierThan/laterThan methods on ExtDate
		if ( self::yearMonthAndDay( $start ) > self::yearMonthAndDay( $end ) ) {
			throw new InvalidArgumentException( 'The start date of a set range cannot be after its end date' );
		}

		$this->start = $start;
		$this->end = $end;
	}

	private function assertIsNotQualified( ExtDate $date ): void {
		if ( $date->isUncertain() ) {
			throw new InvalidArgumentException( 'Dates in set ranges cannot be uncertain' );
		}

		if ( $date->isApproximate() ) {
			throw new InvalidArgumentException( 'Dates in set ranges cannot be approximate' );
		}
	}

	/**
	 * @return array<int, int|null>
	 */
	private static function yearMonthAndDay( ExtDate $date ): array {
		return [ $date->getYear(), $date->getMonth(), $date->getDay() ];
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
		$year = $this->start->getYear();
		yield $year;

		while ( $year < $this->end->getYear() ) {
			yield ++$year;
		}
	}

	/**
	 * @return Generator<int, ExtDate>
	 */
	private function months(): Generator {
		foreach ( $this->yearNumbers() as $year ) {
			$firstMonth = $year === $this->start->getYear() ? $this->start->getMonth() : 1;
			$lastMonth = $year === $this->end->getYear() ? $this->end->getMonth() : 12;

			for ( $month = $firstMonth; $month <= $lastMonth; $month++ ) {
				yield new ExtDate( $year, $month );
			}
		}
	}

	/**
	 * @return Generator<int, ExtDate>
	 */
	private function days(): Generator {
		foreach ( $this->months() as $month ) {
			$firstDay = $this->isMonthOf( $month, $this->start ) ? $this->start->getDay() : 1;
			$lastDay = $this->isMonthOf( $month, $this->end ) ? $this->end->getDay() : $this->daysIn( $month );

			for ( $day = $firstDay; $day <= $lastDay; $day++ ) {
				yield new ExtDate( $month->getYear(), $month->getMonth(), $day );
			}
		}
	}

	private function isMonthOf( ExtDate $month, ExtDate $date ): bool {
		return $month->getYear() === $date->getYear() && $month->getMonth() === $date->getMonth();
	}

	private function daysIn( ExtDate $month ): int {
		return Calendar::daysInMonth( $month->getYear(), $month->getMonth() );
	}

	public function getMinAsUnixTimestamp(): int {
		return $this->start->getMin();
	}

	public function getMaxAsUnixTimestamp(): int {
		return $this->end->getMax();
	}
}
