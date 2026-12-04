<?php

declare( strict_types = 1 );

namespace EDTF\Tests\TestDoubles;

use EDTF\EdtfValue;
use Override;

class NullEdtfValue implements EdtfValue {

	#[Override]
	public function getMax(): int {
		return 0;
	}

	#[Override]
	public function getMin(): int {
		return 0;
	}

	#[Override]
	public function covers( EdtfValue $edtf ): bool {
		return false;
	}

}
