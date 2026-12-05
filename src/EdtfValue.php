<?php

declare( strict_types = 1 );

namespace EDTF;

interface EdtfValue {

	/**
	 * @return int unix timestamp of the last second of the last day, in UTC (for a date-time with an offset, in its
	 * time zone), or PHP_INT_MAX for an open or unknown end, as in `1985/..`, `1985/` and `[1985..]`. PHP_INT_MIN for a
	 * last day before -292277022657-01-28, as in `Y-1E15`, and PHP_INT_MAX for one after 292277026596-12-03, as in
	 * `Y1E15`: the first and the last day whose every second has an int timestamp.
	 */
	public function getMax(): int;

	/**
	 * @return int unix timestamp of the first second of the first day, in UTC (for a date-time with an offset, in
	 * its time zone), or PHP_INT_MIN for an open or unknown start, as in `../1985`, `/1985` and `[..1985]`. PHP_INT_MIN
	 * for a first day before -292277022657-01-28, as in `Y-1E15`, and PHP_INT_MAX for one after 292277026596-12-03, as
	 * in `Y1E15`: the first and the last day whose every second has an int timestamp.
	 */
	public function getMin(): int;

	public function covers( EdtfValue $edtf ): bool;

}