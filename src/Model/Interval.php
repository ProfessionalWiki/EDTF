<?php

declare( strict_types = 1 );

namespace EDTF\Model;

use EDTF\EdtfValue;
use EDTF\PackagePrivate\CoversTrait;
use InvalidArgumentException;

class Interval implements EdtfValue {
	use CoversTrait;

	public const NORMAL = 0;
	public const OPEN = 1;
	public const UNKNOWN = 2;

	/**
	 * @throws InvalidArgumentException
	 */
	public function __construct(
		private readonly IntervalSide $start,
		private readonly IntervalSide $end,
		private readonly ?int $significantDigit = null,
		private readonly ?int $estimated = null
	) {
		$this->assertAtLeastOneSideIsNormal();
		$this->assertStartIsNotAfterEnd();
	}

	private function assertAtLeastOneSideIsNormal(): void {
		if ( !$this->start->isNormalInterval() && !$this->end->isNormalInterval() ) {
			throw new InvalidArgumentException( 'Interval needs to have one normal side' );
		}
	}

	private function assertStartIsNotAfterEnd(): void {
		if ( $this->startIsAfterEnd() ) {
			throw new InvalidArgumentException( 'The start date of an interval cannot be after its end date' );
		}
	}

	/**
	 * Dates both before or both after the int range of timestamps share its limit as bounds. They are ordered by
	 * year, since a parsed year beyond four digits has no month or day.
	 */
	private function startIsAfterEnd(): bool {
		$min = $this->getMin();
		$max = $this->getMax();

		if ( $min === $max && $this->isNormalInterval() ) {
			return $this->getStartDate()->getYear() > $this->getEndDate()->getYear();
		}

		return $min > $max;
	}

	public function getMin(): int {
		if ( !$this->hasStartDate() ) {
			return PHP_INT_MIN;
		}

		return $this->getStartDate()->getMin();
	}

	public function getMax(): int {
		if ( !$this->hasEndDate() ) {
			return PHP_INT_MAX;
		}

		return $this->getEndDate()->getMax();
	}

	/**
	 * @return ExtDate|Season
	 */
	public function getStartDate() {
		$date = $this->start->getDate();

		if ( $date === null ) {
			throw new \RuntimeException( 'There is no start date' );
		}

		return $date;
	}

	public function hasStartDate(): bool {
		return $this->start->isNormalInterval();
	}

	/**
	 * @return ExtDate|Season
	 */
	public function getEndDate() {
		$date = $this->end->getDate();

		if ( $date === null ) {
			throw new \RuntimeException( 'There is no end date' );
		}

		return $date;
	}

	public function hasEndDate(): bool {
		return $this->end->isNormalInterval();
	}

	public function getSignificantDigit(): ?int {
		return $this->significantDigit;
	}

	public function getEstimated(): ?int {
		// TODO: looks like this is calculated in the parser rather than on demand here - probably should change
		return $this->estimated;
	}

	public function isNormalInterval(): bool {
		return $this->start->isNormalInterval() && $this->end->isNormalInterval();
	}

	public function isOpenInterval(): bool {
		return $this->start->isOpenInterval() || $this->end->isOpenInterval();
	}

	public function hasOpenEnd(): bool {
		return $this->end->isOpenInterval();
	}

	public function hasOpenStart(): bool {
		return $this->start->isOpenInterval();
	}

	public function isUnknownInterval(): bool {
		return $this->start->isUnknownInterval() || $this->end->isUnknownInterval();
	}

	public function hasUnknownEnd(): bool {
		return $this->end->isUnknownInterval();
	}

	public function hasUnknownStart(): bool {
		return $this->start->isUnknownInterval();
	}
}