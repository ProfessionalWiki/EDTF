<?php

declare( strict_types = 1 );

namespace EDTF\Model;

use EDTF\Contracts\HasPrecision;
use EDTF\EdtfValue;
use EDTF\PackagePrivate\CoversTrait;

class Season implements EdtfValue, HasPrecision {
	use CoversTrait;

	/**
	 * The initial year.
	 * A Season could span into a next one.
	 * @var int
	 */
	private int $year;

	private int $season;

	private UnspecifiedDigit $unspecifiedDigit;

	private ExtDate $start;
	private ExtDate $end;

	/**
	 * @param int $year The year, with its unspecified digits read as 0
	 */
	public function __construct( int $year, int $season, ?UnspecifiedDigit $unspecifiedDigit = null ) {
		$this->year = $year;
		$this->season = $season;
		$this->unspecifiedDigit = $unspecifiedDigit ?? new UnspecifiedDigit();

		$yearWithNines = $this->unspecifiedDigit->yearWithUnspecifiedDigitsAsNine() ?? $year;
		$startMonth = $this->generateStartMonth();
		$this->start = new ExtDate( min( $year, $yearWithNines ), $startMonth );
		$endMonth = $this->generateEndMonth();
		$endYear = max( $year, $yearWithNines ) + ( $endMonth < $startMonth ? 1 : 0 );
		$this->end = new ExtDate( $endYear, $endMonth );
	}

	private function generateStartMonth(): int {
		switch ( $this->season ) {
			case 21:
			case 25:
			case 29:
				return 3;
			case 22:
			case 26:
			case 30:
				return 6;
			case 23:
			case 27:
			case 31:
			case 39:
				return 9;
			case 24:
			case 28:
			case 32:
				return 12;
			case 36:
				return 10;
			case 34:
				return 4;
			case 35:
			case 41:
				return 7;
			case 38:
				return 5;
			default:
				return 1;
		}
	}

	private function generateEndMonth(): int {
		switch ( $this->season ) {
			case 21:
			case 25:
			case 29:
				return 5;
			case 22:
			case 26:
			case 30:
			case 38:
				return 8;
			case 23:
			case 27:
			case 31:
				return 11;
			case 24:
			case 28:
			case 32:
				return 2;
			case 33:
				return 3;
			case 34:
			case 40:
				return 6;
			case 35:
				return 9;
			case 37:
				return 4;
			default:
				return 12;
		}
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
		switch ( $this->season ) {
			case 21:
			case 25:
			case 29:
				return [ 3, 4, 5 ];

			case 22:
			case 26:
			case 30:
				return [ 6, 7, 8 ];

			case 23:
			case 27:
			case 31:
				return [ 9, 10, 11 ];

			case 24:
			case 28:
			case 32:
				return [ 12, 1, 2 ];

			case 33:
				return [ 1, 2, 3 ];

			case 34:
				return [ 4, 5, 6 ];

			case 35:
				return [ 7, 8, 9 ];

			case 36:
				return [ 10, 11, 12 ];

			case 37:
				return [ 1, 2, 3, 4 ];

			case 38:
				return [ 5, 6, 7, 8 ];

			case 39:
				return [ 9, 10, 11, 12 ];

			case 40:
				return [ 1, 2, 3, 4, 5, 6 ];

			case 41:
				return [ 7, 8, 9, 10, 11, 12 ];

			default:
				return [];
		}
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