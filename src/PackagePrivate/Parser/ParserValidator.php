<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Parser;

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

	private Parser $parser;

	private array $messages = [];

	public function __construct( Parser $parser ) {
		$this->parser = $parser;
	}

	public function isValid(): bool {
		$this->validateInput();
		$this->validateYear();
		$this->validateSeason();
		$this->validateDateTime();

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
		}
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

		if ( $season > 0 && $this->isOutsideValidRange( $season ) ) {
			$this->messages[] = "Invalid season number $season in {$this->parser->getInput()} is out of range. Accepted season number is between 21-41";
		}
	}

	private function isOutsideValidRange( int $season ): bool {
		return $season < self::VALID_SEASON_MIN || $season > self::VALID_SEASON_MAX;
	}

	private function validateDateTime(): void {
		$input = $this->parser->getInput();

		if ( $this->parser->getParsedData()->getTime()->getHour() !== null
			&& preg_match( self::PLAIN_DATE_BEFORE_TIME, $input ) !== 1
		) {
			$this->messages[] = "In $input, a time can only follow a plain year-month-day date such as 1985-04-12";
		}
	}

	public function getMessages(): string {
		return implode( "\n", $this->messages );
	}
}