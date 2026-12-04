<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Humanizer\Strategy;

use Override;

final class DefaultStrategy implements LanguageStrategy {

	#[Override]
	public function applyOrdinalEnding( int $number ): string {
		return (string)$number;
	}

	#[Override]
	public function monthUppercaseFirst(): bool {
		return false;
	}
}
