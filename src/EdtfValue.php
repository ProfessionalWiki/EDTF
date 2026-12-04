<?php

declare( strict_types = 1 );

namespace EDTF;

interface EdtfValue {

	/**
	 * @return int unix timestamp of the last second of the last day, in UTC, or PHP_INT_MAX for an open or unknown
	 * end, as in `1985/..`, `1985/` and `[1985..]`
	 */
	public function getMax(): int;

	/**
	 * @return int unix timestamp of the first second of the first day, in UTC, or PHP_INT_MIN for an open or unknown
	 * start, as in `../1985`, `/1985` and `[..1985]`
	 */
	public function getMin(): int;

	public function covers( EdtfValue $edtf ): bool;

}