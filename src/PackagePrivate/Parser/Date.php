<?php

namespace EDTF\PackagePrivate\Parser;

class Date {

	private ?int $monthNum;

	private int $season = 0;

	public function __construct(
		private ?string $year,
		private ?string $month,
		private ?string $day,
		private ?int $yearNum,
		?int $monthNum,
		private ?int $dayNum,
		private ?int $yearSignificantDigit
	) {
		$this->monthNum = $monthNum;

		if ( $this->monthNum > 12 && $this->day === null ) {
			$this->season = $this->monthNum;
			$this->monthNum = null;
		}
	}

	public function getYearNum(): ?int {
		return $this->yearNum;
	}

	public function getMonthNum(): ?int {
		return $this->monthNum;
	}

	public function getDayNum(): ?int {
		return $this->dayNum;
	}

	public function getRawYear(): ?string {
		return $this->year;
	}

	public function getRawMonth(): ?string {
		return $this->month;
	}

	public function getRawDay(): ?string {
		return $this->day;
	}

	public function getSeason(): int {
		return $this->season;
	}

	public function getYearSignificantDigit(): ?int {
		return $this->yearSignificantDigit;
	}

}
