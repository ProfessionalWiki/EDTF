<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Humanizer\Internationalization;

final class Capitalizer {

	private const LANGUAGES_WITH_DOTTED_CAPITAL_I = [ 'az', 'crh-latn', 'tr' ];

	private readonly bool $capitalIIsDotted;

	public function __construct( string $languageCode ) {
		$this->capitalIIsDotted = in_array( $languageCode, self::LANGUAGES_WITH_DOTTED_CAPITAL_I, true );
	}

	public function capitalizeFirstCharacter( string $text ): string {
		$firstCharacter = mb_substr( $text, 0, 1, 'UTF-8' );

		return $this->capital( $firstCharacter ) . substr( $text, strlen( $firstCharacter ) );
	}

	/**
	 * The title case rather than the upper case, which would give Georgian a capital its sentences do not take
	 */
	private function capital( string $character ): string {
		if ( $character === 'i' && $this->capitalIIsDotted ) {
			return 'İ';
		}

		return mb_convert_case( $character, MB_CASE_TITLE, 'UTF-8' );
	}

}
