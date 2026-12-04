<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Humanizer\Strategy;

use Override;

final class EnglishStrategy implements LanguageStrategy {

	#[Override]
	public function applyOrdinalEnding( int $number ): string {
		if ( $number % 100 >= 11 && $number % 100 <= 13 ) {
			return $number . 'th';
		}

		return $number . [ 'th', 'st', 'nd', 'rd', 'th', 'th', 'th', 'th', 'th', 'th' ][abs( $number ) % 10];
	}

	#[Override]
	public function monthUppercaseFirst(): bool {
		return true;
	}
}
