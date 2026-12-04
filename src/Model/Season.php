<?php

declare( strict_types = 1 );

namespace EDTF\Model;

use EDTF\Contracts\HasPrecision;
use EDTF\EdtfValue;
use EDTF\PackagePrivate\CoversTrait;
use InvalidArgumentException;
use Override;

class Season implements EdtfValue, HasPrecision {
	use CoversTrait;

	private const MONTHS = [
		21 => [ 3, 4, 5 ],
		22 => [ 6, 7, 8 ],
		23 => [ 9, 10, 11 ],
		24 => [ 12, 1, 2 ],
		25 => [ 3, 4, 5 ],
		26 => [ 6, 7, 8 ],
		27 => [ 9, 10, 11 ],
		28 => [ 12, 1, 2 ],
		29 => [ 9, 10, 11 ],
		30 => [ 12, 1, 2 ],
		31 => [ 3, 4, 5 ],
		32 => [ 6, 7, 8 ],
		33 => [ 1, 2, 3 ],
		34 => [ 4, 5, 6 ],
		35 => [ 7, 8, 9 ],
		36 => [ 10, 11, 12 ],
		37 => [ 1, 2, 3, 4 ],
		38 => [ 5, 6, 7, 8 ],
		39 => [ 9, 10, 11, 12 ],
		40 => [ 1, 2, 3, 4, 5, 6 ],
		41 => [ 7, 8, 9, 10, 11, 12 ],
	];

	private readonly UnspecifiedDigit $unspecifiedDigit;

	private readonly int $startYear;
	private readonly int $endYear;
	private readonly ExtDate $start;
	private readonly ExtDate $end;

	/**
	 * @param int $year The year, with its unspecified digits read as 0
	 * @throws InvalidArgumentException
	 */
	public function __construct(
		private readonly int $year,
		private readonly int $season,
		?UnspecifiedDigit $unspecifiedDigit = null
	) {
		if ( !array_key_exists( $season, self::MONTHS ) ) {
			throw new InvalidArgumentException( "The season needs to be from 21 to 41, not $season" );
		}

		$this->unspecifiedDigit = $unspecifiedDigit ?? new UnspecifiedDigit();

		$months = $this->getMonths();
		$startMonth = $months[0];
		$endMonth = $months[count( $months ) - 1];
		$yearWithNines = $this->unspecifiedDigit->yearWithUnspecifiedDigitsAsNine() ?? $year;
		$latestYear = max( $year, $yearWithNines );

		$this->startYear = min( $year, $yearWithNines );
		$this->endYear = $endMonth < $startMonth ? self::yearAfter( $latestYear ) : $latestYear;
		$this->start = new ExtDate( $this->startYear, $startMonth );
		$this->end = new ExtDate( $this->endYear, $endMonth );
	}

	private static function yearAfter( int $year ): int {
		if ( $year === PHP_INT_MAX ) {
			throw new InvalidArgumentException( 'The season ends after year ' . PHP_INT_MAX . ', the latest accepted year' );
		}

		return $year + 1;
	}

	#[Override]
	public function getMax(): int {
		return $this->end->getMax();
	}

	#[Override]
	public function getMin(): int {
		return $this->start->getMin();
	}

	/**
	 * Returns the Original Year present in the Season EDTF string definition, with its unspecified digits read as 0.
	 * Some seasons can expand to the next year.
	 *
	 * @return int
	 */
	public function getYear(): int {
		return $this->year;
	}

	public function getUnspecifiedDigit(): UnspecifiedDigit {
		return $this->unspecifiedDigit;
	}

	public function getSeason(): int {
		return $this->season;
	}

	/**
	 * @return int[]
	 */
	public function getMonths(): array {
		return self::MONTHS[$this->season];
	}

	public function getStartMonth(): int {
		return $this->getMonths()[0];
	}

	public function getEndMonth(): int {
		$months = $this->getMonths();

		return $months[count( $months ) - 1];
	}

	public function getStartYear(): int {
		return $this->startYear;
	}

	public function getEndYear(): int {
		return $this->endYear;
	}

	#[Override]
	public function precision(): int {
		return self::PRECISION_SEASON;
	}

	#[Override]
	public function precisionAsString(): string {
		return 'season';
	}
}