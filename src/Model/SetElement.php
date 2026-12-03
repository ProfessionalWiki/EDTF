<?php

declare( strict_types = 1 );

namespace EDTF\Model;

use OverflowException;

interface SetElement {

	/**
	 * @return array<int, ExtDate|Season>
	 * @throws OverflowException when the element contains more than Set::MAX_DATES dates
	 */
	public function getAllDates(): array;

	public function getMinAsUnixTimestamp(): int;
	public function getMaxAsUnixTimestamp(): int;

}
