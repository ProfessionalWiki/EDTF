<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Parser;

use EDTF\PackagePrivate\Calendar;
use EDTF\PackagePrivate\LeapYears;

/**
 * @internal
 */
class ParserValidator {

	private const VALID_SEASON_MIN = 21;
	private const VALID_SEASON_MAX = 41;

	private const PLAIN_DATE_BEFORE_TIME = '/^-?\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])T/';

	private const PLAIN_YEAR_WITH_SIGNIFICANT_DIGITS = '/^Y?-?\d+(E\d+)?S\d+$/';

	private const FOUR_DIGIT_YEAR = '/^-?[\dX]{4}$/';

	private const LEADING_ZERO = '/^-?0\d/';

	private const YEAR_ZERO_WITH_MINUS_SIGN = '/^-0+(E\d+)?$/';

	private const ACCEPTED_YEARS = 'Accepted years are between -' . PHP_INT_MAX . ' and ' . PHP_INT_MAX;

	/**
	 * @return string[] Messages that name problems of the date; none if it is valid
	 */
	public function getMessages( ParsedDate $date ): array {
		$yearMessage = $this->yearMessage( $date );

		if ( $yearMessage !== null ) {
			return [ $yearMessage ];
		}

		$messages = array_values( array_filter( [
			$this->seasonMessage( $date ),
			$this->dayMessage( $date ),
			$this->timeMessage( $date ),
			$this->significantDigitPlacementMessage( $date ),
			$this->significantDigitCountMessage( $date ),
		] ) );

		// One message is enough, and for a season, date-time or significant digits the % hint would mislead
		if ( $messages === [] ) {
			$messages = array_filter( [ $this->qualifierMessage( $date ) ] );
		}

		return $messages;
	}

	private function yearMessage( ParsedDate $date ): ?string {
		$input = $date->input;
		$yearNum = $date->yearNum;
		$hasY = str_contains( $date->year, 'Y' );
		$hasMonth = $date->monthNum !== null;

		if ( ltrim( $yearNum, '+-' ) === '' ) {
			return "In $input, the date needs a year such as 1985 or XXXX";
		}

		if ( str_starts_with( $yearNum, '+' ) ) {
			return "In $input, a year cannot have a plus sign";
		}

		if ( !self::yearDigitsAreValid( $yearNum, $hasY, $hasMonth ) ) {
			return $hasMonth
				? "In $input, a year before a month or season needs four digits and no Y"
				: "In $input, a year needs four digits and no Y, such as 0985, or a Y if it is after 9999 or before -9999";
		}

		if ( $hasY && str_contains( $yearNum, 'X' ) ) {
			return "In $input, a year with Y cannot have X digits";
		}

		if ( $hasY && preg_match( self::LEADING_ZERO, $yearNum ) === 1 ) {
			return "In $input, a year with Y cannot have a leading zero";
		}

		if ( str_contains( $yearNum, 'E0' ) ) {
			return "In $input, the exponent after E cannot start with 0";
		}

		if ( preg_match( self::YEAR_ZERO_WITH_MINUS_SIGN, $yearNum ) === 1 ) {
			return "In $input, year 0 cannot have a minus sign";
		}

		if ( !YearNumber::isInAcceptedRange( $yearNum ) ) {
			return "Year in $input is out of range. " . self::ACCEPTED_YEARS;
		}

		return null;
	}

	/**
	 * EDTF limits Y to years after 9999 or before -9999, but sets no limit on a year in exponential form
	 */
	private static function yearDigitsAreValid( string $yearNum, bool $hasY, bool $hasMonth ): bool {
		if ( $hasY ) {
			return !$hasMonth
				&& ( str_contains( $yearNum, 'E' ) || abs( (float)str_replace( 'X', '9', $yearNum ) ) > 9999 );
		}

		return preg_match( self::FOUR_DIGIT_YEAR, $yearNum ) === 1;
	}

	private function seasonMessage( ParsedDate $date ): ?string {
		$season = $date->season();

		if ( $season === null ) {
			return null;
		}

		if ( $season < self::VALID_SEASON_MIN || $season > self::VALID_SEASON_MAX ) {
			return "In $date->input, $season is neither a month from 01 to 12 nor a season from 21 to 41";
		}

		if ( strpbrk( $date->input, '?~%' ) !== false ) {
			return "In $date->input, a season cannot be uncertain or approximate";
		}

		return null;
	}

	private function dayMessage( ParsedDate $date ): ?string {
		if ( $date->dayNum === null ) {
			return null;
		}

		$days = self::numbersWithDigits( 31, $date->dayNum );
		$months = self::numbersWithDigits( 12, (string)$date->monthNum );

		if ( $months === [] ) {
			return "In $date->input, a day can only follow a month from 01 to 12";
		}

		if ( !self::someMonthHasDay( $months, min( $days ), $date->yearNum ) ) {
			return "Day in $date->input is not in any month and year its digits allow";
		}

		return null;
	}

	/**
	 * @return int[] The numbers from 1 to $last whose two digits match $digits, in which X stands for any digit
	 */
	private static function numbersWithDigits( int $last, string $digits ): array {
		$numbers = [];

		foreach ( self::digitsMatching( $digits[0] ) as $tens ) {
			foreach ( self::digitsMatching( $digits[1] ) as $ones ) {
				$numbers[] = 10 * $tens + $ones;
			}
		}

		return array_filter( $numbers, static fn ( int $number ): bool => $number >= 1 && $number <= $last );
	}

	/**
	 * @return int[]
	 */
	private static function digitsMatching( string $digit ): array {
		return $digit === 'X' ? range( 0, 9 ) : [ (int)$digit ];
	}

	/**
	 * @param int[] $months
	 */
	private static function someMonthHasDay( array $months, int $day, string $yearNum ): bool {
		foreach ( $months as $month ) {
			if ( $day <= Calendar::DAYS_IN_MONTH_OF_COMMON_YEAR[$month] ) {
				return true;
			}
		}

		return $day === 29 && in_array( 2, $months, true ) && self::allowsLeapYear( $yearNum );
	}

	private static function allowsLeapYear( string $yearNum ): bool {
		return LeapYears::earliestAndLatest(
			(int)str_replace( 'X', '0', $yearNum ),
			(int)str_replace( 'X', '9', $yearNum )
		) !== [];
	}

	private function timeMessage( ParsedDate $date ): ?string {
		if ( $date->hasTime() && preg_match( self::PLAIN_DATE_BEFORE_TIME, $date->input ) !== 1 ) {
			return "In $date->input, a time can only follow a plain year-month-day date such as 1985-04-12";
		}

		return null;
	}

	private function significantDigitPlacementMessage( ParsedDate $date ): ?string {
		if ( $date->yearSignificantDigit !== null
			&& preg_match( self::PLAIN_YEAR_WITH_SIGNIFICANT_DIGITS, $date->input ) !== 1
		) {
			return "In $date->input, only a plain year such as 1950 can have significant digits";
		}

		return null;
	}

	private function significantDigitCountMessage( ParsedDate $date ): ?string {
		$significantDigits = $date->yearSignificantDigit;

		if ( $significantDigits === null ) {
			return null;
		}

		$input = $date->input;
		$yearDigitCount = strlen( $date->yearDigits() );

		if ( (int)$significantDigits === 0 ) {
			return "In $input, the number of significant digits needs to be at least 1";
		}

		if ( str_starts_with( $significantDigits, '0' ) ) {
			return "In $input, the number of significant digits cannot start with 0";
		}

		if ( (int)$significantDigits > $yearDigitCount ) {
			return "In $input, the number of significant digits needs to be at most $yearDigitCount, "
				. 'the number of digits in the year';
		}

		if ( !YearNumber::isInAcceptedRange( str_replace( 'X', '9', $date->significantDigitMask() ) ) ) {
			return "In $input, the significant digits allow years out of range. " . self::ACCEPTED_YEARS;
		}

		return null;
	}

	private function qualifierMessage( ParsedDate $date ): ?string {
		$ownAndLaterFlagsPerComponent = [
			'year' => [ $date->yearOpenFlag . $date->yearCloseFlag, $date->monthCloseFlag . $date->dayCloseFlag ],
			'month' => [ $date->monthOpenFlag . $date->monthCloseFlag, $date->dayCloseFlag ],
			'day' => [ $date->dayOpenFlag . $date->dayCloseFlag, '' ],
		];

		foreach ( $ownAndLaterFlagsPerComponent as $component => [ $ownFlags, $laterFlags ] ) {
			if ( strlen( $ownFlags . $laterFlags ) > 1 ) {
				return $this->multipleQualifiersMessage( $date->input, $component, $ownFlags, $laterFlags );
			}
		}

		return null;
	}

	private function multipleQualifiersMessage(
		string $input,
		string $component,
		string $ownFlags,
		string $laterFlags
	): string {
		$message = "In $input, more than one qualifier applies to the $component";

		if ( $laterFlags === '' && in_array( $ownFlags, [ '?~', '~?' ], true ) ) {
			return $message . '; write ? and ~ together as %';
		}

		return $message;
	}

}
