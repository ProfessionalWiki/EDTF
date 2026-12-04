<?php

declare( strict_types = 1 );

namespace EDTF\Model;

use EDTF\Contracts\HasPrecision;
use EDTF\EdtfValue;
use EDTF\PackagePrivate\CoversTrait;

class Season implements EdtfValue, HasPrecision {
	use CoversTrait;

	private readonly UnspecifiedDigit $unspecifiedDigit;

	private readonly ExtDate $start;
	private readonly ExtDate $end;

	/**
	 * @param int $year The year, with its unspecified digits read as 0
	 */
	public function __construct(
		private readonly int $year,
		private readonly int $season,
		?UnspecifiedDigit $unspecifiedDigit = null
	) {
		$this->unspecifiedDigit = $unspecifiedDigit ?? new UnspecifiedDigit();

		$yearWithNines = $this->unspecifiedDigit->yearWithUnspecifiedDigitsAsNine() ?? $year;
		$startMonth = $this->generateStartMonth();
		$this->start = new ExtDate( min( $year, $yearWithNines ), $startMonth );
		$endMonth = $this->generateEndMonth();
		$endYear = max( $year, $yearWithNines ) + ( $endMonth < $startMonth ? 1 : 0 );
		$this->end = new ExtDate( $endYear, $endMonth );
	}

	private function generateStartMonth(): int {
		return match ( $this->season ) {
			21, 25, 31 => 3,
			22, 26, 32 => 6,
			23, 27, 29, 39 => 9,
			24, 28, 30 => 12,
			36 => 10,
			34 => 4,
			35, 41 => 7,
			38 => 5,
			default => 1,
		};
	}

	private function generateEndMonth(): int {
		return match ( $this->season ) {
			21, 25, 31 => 5,
			22, 26, 32, 38 => 8,
			23, 27, 29 => 11,
			24, 28, 30 => 2,
			33 => 3,
			34, 40 => 6,
			35 => 9,
			37 => 4,
			default => 12,
		};
	}

	public function getMax(): int {
		return $this->end->getMax();
	}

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

	public function getMonths(): array {
		return match ( $this->season ) {
			21, 25, 31 => [ 3, 4, 5 ],
			22, 26, 32 => [ 6, 7, 8 ],
			23, 27, 29 => [ 9, 10, 11 ],
			24, 28, 30 => [ 12, 1, 2 ],
			33 => [ 1, 2, 3 ],
			34 => [ 4, 5, 6 ],
			35 => [ 7, 8, 9 ],
			36 => [ 10, 11, 12 ],
			37 => [ 1, 2, 3, 4 ],
			38 => [ 5, 6, 7, 8 ],
			39 => [ 9, 10, 11, 12 ],
			40 => [ 1, 2, 3, 4, 5, 6 ],
			41 => [ 7, 8, 9, 10, 11, 12 ],
			default => [],
		};
	}

	public function getStartMonth(): int {
		return $this->start->getMonth();
	}

	public function getEndMonth(): int {
		return $this->end->getMonth();
	}

	public function getStartYear(): int {
		return $this->start->getYear();
	}

	public function getEndYear(): int {
		return $this->end->getYear();
	}

	public function precision(): int {
		return self::PRECISION_SEASON;
	}

	public function precisionAsString(): string {
		return 'season';
	}
}