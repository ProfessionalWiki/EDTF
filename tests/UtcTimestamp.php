<?php

declare( strict_types = 1 );

namespace EDTF\Tests;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

class UtcTimestamp {

	/**
	 * @param string $dateTime Such as 1985-04-12, -0045-04-12T23:59:59, or +10000-02-29 for a year with more than four
	 * digits
	 */
	public static function of( string $dateTime ): int {
		$parsed = new DateTimeImmutable( $dateTime, new DateTimeZone( 'UTC' ) );

		if ( DateTimeImmutable::getLastErrors() !== false ) {
			throw new InvalidArgumentException( "$dateTime is not a real date" );
		}

		return $parsed->getTimestamp();
	}

}
