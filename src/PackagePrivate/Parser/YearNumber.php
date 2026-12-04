<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Parser;

/**
 * A year written as digits with an optional minus sign and exponent, such as 1985, -0045 or -17E7
 *
 * @internal
 */
final class YearNumber {

	private const LATEST_YEAR = PHP_INT_MAX . '';

	/**
	 * From -PHP_INT_MAX to PHP_INT_MAX, which leaves out PHP_INT_MIN so that every year can be negated
	 */
	public static function isInAcceptedRange( string $year ): bool {
		$digits = ltrim( self::withoutExponent( $year ), '-0' );

		if ( strlen( $digits ) === strlen( self::LATEST_YEAR ) ) {
			return strcmp( $digits, self::LATEST_YEAR ) <= 0;
		}

		return strlen( $digits ) < strlen( self::LATEST_YEAR );
	}

	/**
	 * Exact for a year in the accepted range
	 */
	public static function toInt( string $year ): int {
		return (int)self::withoutExponent( $year );
	}

	/**
	 * Writes out no more zeros than PHP_INT_MAX has digits, which keeps a year with a larger exponent out of range.
	 * The exponent is read as a float, since an int cast reads one too large for a float as 0.
	 */
	private static function withoutExponent( string $year ): string {
		if ( !str_contains( $year, 'E' ) ) {
			return $year;
		}

		[ $digits, $exponent ] = explode( 'E', $year );
		$zeros = (int)min( (float)$exponent, strlen( self::LATEST_YEAR ) );

		return $digits . str_repeat( '0', $zeros );
	}

}
