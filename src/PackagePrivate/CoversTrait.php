<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate;

use EDTF\EdtfValue;
use Override;

/**
 * TODO: this could be an object or service used inside of SpecificEdtfType::covers()
 *
 * @phpstan-require-implements EdtfValue
 */
trait CoversTrait {

	#[Override]
	public function covers( EdtfValue $edtf ): bool {
		$min = $this->getMin();
		$max = $this->getMax();
		$isWithin = static fn ( int $timestamp ): bool => $timestamp >= $min && $timestamp <= $max;

		$edtfMin = $edtf->getMin();
		$edtfMax = $edtf->getMax();
		return $isWithin( $edtfMin ) || $isWithin( $edtfMax );
	}
}