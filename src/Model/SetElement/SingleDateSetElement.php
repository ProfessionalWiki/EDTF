<?php

declare( strict_types = 1 );

namespace EDTF\Model\SetElement;

use EDTF\Model\ExtDate;
use EDTF\Model\Season;
use EDTF\Model\SetElement;
use Override;

class SingleDateSetElement implements SetElement {

	public function __construct( private readonly ExtDate|Season $edtf ) {
	}

	public function getDate(): ExtDate|Season {
		return $this->edtf;
	}

	/**
	 * @return array<int, ExtDate|Season>
	 */
	#[Override]
	public function getAllDates(): array {
		return [ $this->edtf ];
	}

	#[Override]
	public function getMinAsUnixTimestamp(): int {
		return $this->edtf->getMin();
	}

	#[Override]
	public function getMaxAsUnixTimestamp(): int {
		return $this->edtf->getMax();
	}

}
