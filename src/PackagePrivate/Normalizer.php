<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate;

use EDTF\EdtfNormalizer;
use EDTF\EdtfValidator;
use Override;

final class Normalizer implements EdtfNormalizer {

	private const SEPARATOR_WITH_SPACES = '# ?([\[\]{},/]|\.\.) ?#';

	private const FORMER_UNCERTAIN_AND_APPROXIMATE = '/(?<=[\dX])\?~/';

	public function __construct( private readonly EdtfValidator $validator ) {
	}

	#[Override]
	public function normalize( string $string ): string {
		$normalized = self::replaceFormerQualifier( strtoupper( self::removeSpaces( $string ) ) );

		return $this->validator->isValidEdtf( $normalized ) ? $normalized : $string;
	}

	/**
	 * Leaves other spaces, since they can carry meaning: "2001 - 10" can be a range, and "~ 2004-06" is not "~2004-06"
	 */
	private static function removeSpaces( string $string ): string {
		$singleSpaced = trim( (string)preg_replace( '/\p{Zs}+/u', ' ', $string ), ' ' );

		return (string)preg_replace( self::SEPARATOR_WITH_SPACES, '$1', $singleSpaced );
	}

	/**
	 * Leaves "~?" and "?~" before a year, since "1950~?" and "?~1950" can be ranges with an unknown end or start
	 */
	private static function replaceFormerQualifier( string $string ): string {
		return (string)preg_replace( self::FORMER_UNCERTAIN_AND_APPROXIMATE, '%', $string );
	}

}
