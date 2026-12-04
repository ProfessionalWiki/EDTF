<?php

declare( strict_types = 1 );

namespace EDTF\Model\SetElement;

use EDTF\Model\ExtDate;
use EDTF\Model\Season;
use EDTF\Model\SetElement;

/**
 * 2021.. and ..2021
 */
class OpenSetElement implements SetElement {

	public function __construct(
		private readonly ExtDate|Season $edtf,
		private readonly bool $isOpenEnd
	) {
	}

	public function getDate(): ExtDate|Season {
		return $this->edtf;
	}

	public function isOpenEnd(): bool {
		return $this->isOpenEnd;
	}

	/**
	 * @return array<int, ExtDate|Season>
	 */
	public function getAllDates(): array {
		return [ $this->edtf ];
	}

	public function getMinAsUnixTimestamp(): int {
		if ( $this->isOpenEnd ) {
			// 2020..
			// -1000..
			return $this->edtf->getMin();
		}

		// ..2020
		// ..-1000
		return PHP_INT_MIN;
	}

	public function getMaxAsUnixTimestamp(): int {
		if ( $this->isOpenEnd ) {
			// 2020..
			// -1000..
			return PHP_INT_MAX;
		}

		// ..2020
		// ..-1000
		return $this->edtf->getMax();
	}

}
