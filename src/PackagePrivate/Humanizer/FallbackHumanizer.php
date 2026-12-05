<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Humanizer;

use EDTF\EdtfValue;
use EDTF\Humanizer;
use EDTF\PackagePrivate\Humanizer\Internationalization\UnknownMessageKey;
use Override;

/**
 * Humanizes in the first language that has every message the humanization uses, so that no humanization mixes
 * languages
 */
final class FallbackHumanizer implements Humanizer {

	/**
	 * @param list<Humanizer> $humanizers One per language, in lookup order
	 */
	public function __construct( private readonly array $humanizers ) {
	}

	/**
	 * @throws UnknownMessageKey
	 */
	#[Override]
	public function humanize( EdtfValue $edtf ): string {
		foreach ( $this->humanizers as $humanizer ) {
			try {
				return $humanizer->humanize( $edtf );
			} catch ( UnknownMessageKey $missingMessage ) {
			}
		}

		throw $missingMessage ?? new UnknownMessageKey( 'No language to humanize in' );
	}

}
