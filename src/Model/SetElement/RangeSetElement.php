<?php

declare( strict_types = 1 );

namespace EDTF\Model\SetElement;

use Carbon\Carbon;
use EDTF\Model\ExtDate;
use EDTF\Model\Set;
use EDTF\Model\SetElement;
use Generator;
use InvalidArgumentException;
use LogicException;
use OverflowException;

/**
 * 2011..2042
 */
class RangeSetElement implements SetElement {

	private ExtDate $start;
	private ExtDate $end;

	public function __construct( ExtDate $start, ExtDate $end ) {
		if ( $start->precision() !== $end->precision() ) {
			throw new InvalidArgumentException( 'The precision of dates in a set range needs to be the same' );
		}

		if ( $this->hasUnknownYear( $start ) || $this->hasUnknownYear( $end ) ) {
			throw new InvalidArgumentException( 'Dates in a set range need a known year' );
		}

		// TODO: refactor to earlierThan/laterThan methods on ExtDate
		if ( $start->getMax() >= $end->getMin() ) {
			throw new InvalidArgumentException( 'The start date of a set range needs to end before its end date begins' );
		}

		$this->start = $start;
		$this->end = $end;
	}

	private function hasUnknownYear( ExtDate $date ): bool {
		return $date->getYear() === null || $date->getUnspecifiedDigit()->fullyUnspecifiedYear();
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
		$start = $this->firstPossibleDate( $this->start );
		$end = $this->firstPossibleDate( $this->end );

		switch ( $this->start->precision() ) {
			case ExtDate::PRECISION_YEAR:
				return $this->years( $start, $end );
			case ExtDate::PRECISION_MONTH:
				return $this->months( $start, $end );
			case ExtDate::PRECISION_DAY:
				return $this->days( $start, $end );
			default:
				throw new LogicException();
		}
	}

	/**
	 * The parser gives a month or day such as 0X no value, so a range starts or ends at its first possible one
	 */
	private function firstPossibleDate( ExtDate $date ): ExtDate {
		return new ExtDate(
			$date->getEarliestYear(),
			$date->getMonth() ?? 1,
			$date->precision() === ExtDate::PRECISION_DAY ? $date->getDay() ?? 1 : null
		);
	}

	/**
	 * @return Generator<int, ExtDate>
	 */
	private function years( ExtDate $start, ExtDate $end ): Generator {
		for ( $year = $start->getYear(); $year <= $end->getYear(); $year++ ) {
			yield new ExtDate( $year );
		}
	}

	/**
	 * @return Generator<int, ExtDate>
	 */
	private function months( ExtDate $start, ExtDate $end ): Generator {
		for ( $year = $start->getYear(); $year <= $end->getYear(); $year++ ) {
			$firstMonth = $year === $start->getYear() ? $start->getMonth() : 1;
			$lastMonth = $year === $end->getYear() ? $end->getMonth() : 12;

			for ( $month = $firstMonth; $month <= $lastMonth; $month++ ) {
				yield new ExtDate( $year, $month );
			}
		}
	}

	/**
	 * @return Generator<int, ExtDate>
	 */
	private function days( ExtDate $start, ExtDate $end ): Generator {
		foreach ( $this->months( $start, $end ) as $month ) {
			$firstDay = $this->isMonthOf( $month, $start ) ? $start->getDay() : 1;
			$lastDay = $this->isMonthOf( $month, $end ) ? $end->getDay() : $this->daysIn( $month );

			for ( $day = $firstDay; $day <= $lastDay; $day++ ) {
				yield new ExtDate( $month->getYear(), $month->getMonth(), $day );
			}
		}
	}

	private function isMonthOf( ExtDate $month, ExtDate $date ): bool {
		return $month->getYear() === $date->getYear() && $month->getMonth() === $date->getMonth();
	}

	private function daysIn( ExtDate $month ): int {
		return Carbon::create( $month->getYear(), $month->getMonth() )->daysInMonth;
	}

	public function getMinAsUnixTimestamp(): int {
		return $this->start->getMin();
	}

	public function getMaxAsUnixTimestamp(): int {
		return $this->end->getMax();
	}
}
