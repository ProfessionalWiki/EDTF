<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Parser;

use EDTF\Model\UnspecifiedDigit;
use EDTF\PackagePrivate\LeapYears;

/**
 * @internal
 */
class ParserValidator {

	private const VALID_SEASON_MIN = 21;
	private const VALID_SEASON_MAX = 41;

	/**
	 * getMin() and getMax() return int Unix timestamps. PHP before 8.1 computes them wrongly for years beyond about
	 * ±40 billion, and beyond about ±292 billion they no longer fit in an int.
	 */
	private const EARLIEST_YEAR = -9999999999;
	private const LATEST_YEAR = 9999999999;

	private const PLAIN_DATE_BEFORE_TIME = '/^-?\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])T/';
	private const DAYS_IN_MONTH_OF_COMMON_YEAR = [
		1 => 31, 2 => 28, 3 => 31, 4 => 30, 5 => 31, 6 => 30, 7 => 31, 8 => 31, 9 => 30, 10 => 31, 11 => 30, 12 => 31
	];

	private const PLAIN_YEAR_WITH_SIGNIFICANT_DIGITS = '/^Y?-?\d+(E\d+)?S\d+$/';

	private const FOUR_DIGIT_YEAR = '/^-?[\dX]{4}$/';

	private const LEADING_ZERO = '/^-?0\d/';

	private const YEAR_ZERO_WITH_MINUS_SIGN = '/^-0+(E\d+)?$/';

	private Parser $parser;

	private array $messages = [];

	public function __construct( Parser $parser ) {
		$this->parser = $parser;
	}

	public function isValid(): bool {
		$this->validateInput();
		$this->validateYearForm();

		if ( $this->messages !== [] ) {
			return false;
		}

		$this->validateYear();
		$this->validateSeason();
		$this->validateDay();
		$this->validateDateTime();
		$this->validateSignificantDigits();
		$this->validateQualifiers();

		return 0 === count( $this->messages );
	}

	private function validateInput(): void {
		$parser = $this->parser;
		$input = $parser->getInput();
		$matches = $parser->getMatches();

		$hasValue = false;
		/** @var mixed $v
		 * Need this to satisfy Psalm check
		 */
		foreach ( $matches as $k => $v ) {
			if ( !is_string( $v ) ) {
				$this->messages[] = "Invalid data format: $k must be a string";
				break;
			}
			if ( "" != $v ) {
				$hasValue = true;
			}
		}

		if ( !$hasValue ) {
			$this->messages[] = "Invalid edtf format $input";
		} elseif ( ltrim( (string)( $matches['yearNum'] ?? '' ), '+-' ) === '' ) {
			$this->messages[] = "In $input, the date needs a year such as 1985 or XXXX";
		}
	}

	private function validateYearForm(): void {
		if ( $this->messages !== [] ) {
			return;
		}

		$matches = $this->parser->getMatches();
		$yearNum = (string)( $matches['yearNum'] ?? '' );
		$hasY = strpos( (string)( $matches['year'] ?? '' ), 'Y' ) !== false;
		$hasMonth = (string)( $matches['monthNum'] ?? '' ) !== '';
		$input = $this->parser->getInput();

		if ( strpos( $yearNum, '+' ) === 0 ) {
			$this->messages[] = "In $input, a year cannot have a plus sign";
		} elseif ( !self::yearDigitsAreValid( $yearNum, $hasY, $hasMonth ) ) {
			$this->messages[] = $hasMonth
				? "In $input, a year before a month or season needs four digits and no Y"
				: "In $input, a year needs four digits and no Y, such as 0985, or a Y if it is after 9999 or before -9999";
		} elseif ( $hasY && strpos( $yearNum, 'X' ) !== false ) {
			$this->messages[] = "In $input, a year with Y cannot have X digits";
		} elseif ( $hasY && preg_match( self::LEADING_ZERO, $yearNum ) === 1 ) {
			$this->messages[] = "In $input, a year with Y cannot have a leading zero";
		} elseif ( strpos( $yearNum, 'E0' ) !== false ) {
			$this->messages[] = "In $input, the exponent after E cannot start with 0";
		} elseif ( preg_match( self::YEAR_ZERO_WITH_MINUS_SIGN, $yearNum ) === 1 ) {
			$this->messages[] = "In $input, year 0 cannot have a minus sign";
		}
	}

	/**
	 * EDTF limits Y to years after 9999 or before -9999, but sets no limit on a year in exponential form
	 */
	private static function yearDigitsAreValid( string $yearNum, bool $hasY, bool $hasMonth ): bool {
		if ( $hasY ) {
			return !$hasMonth
				&& ( strpos( $yearNum, 'E' ) !== false || abs( (float)str_replace( 'X', '9', $yearNum ) ) > 9999 );
		}

		return preg_match( self::FOUR_DIGIT_YEAR, $yearNum ) === 1;
	}

	private function validateYear(): void {
		$year = $this->parser->getYearWithNines();

		if ( $year < self::EARLIEST_YEAR || $year > self::LATEST_YEAR ) {
			$this->messages[] = "Year in {$this->parser->getInput()} is out of range. Accepted years are between "
				. self::EARLIEST_YEAR . ' and ' . self::LATEST_YEAR;
		}
	}

	private function validateSeason(): void {
		$season = $this->parser->getParsedData()->getDate()->getSeason();

		if ( $season === 0 ) {
			return;
		}

		$input = $this->parser->getInput();

		if ( $this->isOutsideValidRange( $season ) ) {
			$this->messages[] = "In $input, $season is neither a month from 01 to 12 nor a season from 21 to 41";
		} elseif ( strpbrk( $input, '?~%' ) !== false ) {
			$this->messages[] = "In $input, a season cannot be uncertain or approximate";
		}
	}

	private function isOutsideValidRange( int $season ): bool {
		return $season < self::VALID_SEASON_MIN || $season > self::VALID_SEASON_MAX;
	}

	private function validateDay(): void {
		$matches = $this->parser->getMatches();
		$dayDigits = (string)( $matches['dayNum'] ?? '' );

		if ( $dayDigits === '' ) {
			return;
		}

		$input = $this->parser->getInput();
		$days = self::numbersWithDigits( 31, $dayDigits );
		$months = self::numbersWithDigits( 12, (string)( $matches['monthNum'] ?? '' ) );

		if ( $months === [] ) {
			$this->messages[] = "In $input, a day can only follow a month from 01 to 12";
		} elseif ( !self::someMonthHasDay( $months, min( $days ), (string)( $matches['yearNum'] ?? '' ) ) ) {
			$this->messages[] = "Day in $input is not in any month and year its digits allow";
		}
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

		return array_filter( $numbers, fn ( int $number ): bool => $number >= 1 && $number <= $last );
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
	private static function someMonthHasDay( array $months, int $day, string $yearDigits ): bool {
		foreach ( $months as $month ) {
			if ( $day <= self::DAYS_IN_MONTH_OF_COMMON_YEAR[$month] ) {
				return true;
			}
		}

		return $day === 29 && in_array( 2, $months, true ) && self::allowsLeapYear( $yearDigits );
	}

	private static function allowsLeapYear( string $yearDigits ): bool {
		return LeapYears::earliestAndLatest(
			(int)str_replace( 'X', '0', $yearDigits ),
			(int)str_replace( 'X', '9', $yearDigits )
		) !== [];
	}

	private function validateDateTime(): void {
		$input = $this->parser->getInput();

		if ( $this->parser->getParsedData()->getTime()->getHour() !== null
			&& preg_match( self::PLAIN_DATE_BEFORE_TIME, $input ) !== 1
		) {
			$this->messages[] = "In $input, a time can only follow a plain year-month-day date such as 1985-04-12";
		}
	}

	private function validateSignificantDigits(): void {
		$significantDigits = $this->parser->getParsedData()->getDate()->getYearSignificantDigit();

		if ( $significantDigits === null ) {
			return;
		}

		$input = $this->parser->getInput();
		$yearDigitCount = strlen( $this->parser->getYearDigits() );

		if ( preg_match( self::PLAIN_YEAR_WITH_SIGNIFICANT_DIGITS, $input ) !== 1 ) {
			$this->messages[] = "In $input, only a plain year such as 1950 can have significant digits";
		}

		if ( $significantDigits === 0 ) {
			$this->messages[] = "In $input, the number of significant digits needs to be at least 1";
		} elseif ( strpos( (string)( $this->parser->getMatches()['yearSignificantDigit'] ?? '' ), '0' ) === 0 ) {
			$this->messages[] = "In $input, the number of significant digits cannot start with 0";
		} elseif ( $significantDigits > $yearDigitCount ) {
			$this->messages[] = "In $input, the number of significant digits needs to be at most $yearDigitCount, "
				. 'the number of digits in the year';
		}
	}

	private function validateQualifiers(): void {
		// One message is enough, and for a season, date-time or significant digits the % hint would mislead
		if ( $this->messages !== [] ) {
			return;
		}

		$qualification = $this->parser->getParsedData()->getQualification();

		$ownAndLaterFlagsPerComponent = [
			'year' => [
				$qualification->getYearOpenFlag() . $qualification->getYearCloseFlag(),
				$qualification->getMonthCloseFlag() . $qualification->getDayCloseFlag()
			],
			'month' => [
				$qualification->getMonthOpenFlag() . $qualification->getMonthCloseFlag(),
				(string)$qualification->getDayCloseFlag()
			],
			'day' => [ $qualification->getDayOpenFlag() . $qualification->getDayCloseFlag(), '' ],
		];

		foreach ( $ownAndLaterFlagsPerComponent as $component => [ $ownFlags, $laterFlags ] ) {
			if ( strlen( $ownFlags . $laterFlags ) > 1 ) {
				$this->messages[] = $this->multipleQualifiersMessage( $component, $ownFlags, $laterFlags );
				return;
			}
		}
	}

	private function multipleQualifiersMessage( string $component, string $ownFlags, string $laterFlags ): string {
		$message = "In {$this->parser->getInput()}, more than one qualifier applies to the $component";

		if ( $laterFlags === '' && in_array( $ownFlags, [ '?~', '~?' ], true ) ) {
			return $message . '; write ? and ~ together as %';
		}

		return $message;
	}

	public function getMessages(): string {
		return implode( "\n", $this->messages );
	}
}