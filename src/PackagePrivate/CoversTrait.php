<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate;

use EDTF\EdtfValue;

/**
 * TODO: this could be an object or service used inside of SpecificEdtfType::covers()
 */
trait CoversTrait {

	public function covers( EdtfValue $edtf ): bool {
		// An open set element gives its open side as 0, which can put the minimum after the maximum
		$bounds = [ $this->getMin(), $this->getMax() ];
		$min = min( $bounds );
		$max = max( $bounds );
		$isWithin = fn ( int $timestamp ): bool => $timestamp >= $min && $timestamp <= $max;

		$edtfMin = $edtf->getMin();
		$edtfMax = $edtf->getMax();
		return $isWithin( $edtfMin ) || $isWithin( $edtfMax );
	}
}