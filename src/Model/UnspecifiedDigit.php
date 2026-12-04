<?php

declare( strict_types = 1 );

namespace EDTF\Model;

use InvalidArgumentException;

class UnspecifiedDigit {

	private readonly int $year;
	private readonly int $month;
	private readonly int $day;

	private readonly ?string $rawYear;
	private readonly ?string $rawMonth;
	private readonly ?string $rawDay;

	public function __construct( ?string $year = null, ?string $month = null, ?string $day = null ) {
		$this->rawYear = $year;
		$this->rawMonth = $month;
		$this->rawDay = $day;

		// TODO: this looks like parsing code - probably constructor params should be required and parsing code outside of the instance
		$this->year = $this->sumUnspecifiedDigit( $year );
		$this->month = $this->sumUnspecifiedDigit( $month );
		$this->day = $this->sumUnspecifiedDigit( $day );
	}

	private function sumUnspecifiedDigit( ?string $data = null ): int {
		$data ??= "";
		$count = 0;
		$lists = count_chars( $data, 1 );
		foreach ( $lists as $i => $v ) {
			// 88 is X char
			if ( "X" === chr( $i ) ) {
				$count = $v;
			}
		}
		return $count;
	}

	public function specified( ?string $part = null ): bool {
		return false === $this->unspecified( $part );
	}

	public function unspecified( ?string $part = null ): bool {
		if ( !is_null( $part ) ) {
			$this->validatePartName( $part );
			return $this->$part > 0;
		}
		return $this->unspecified( 'year' ) || $this->unspecified( 'month' ) || $this->unspecified( 'day' );
	}

	private function validatePartName( string $part ): void {
		$validPartName = [ 'year', 'month', 'day' ];

		if ( !in_array( $part, $validPartName ) ) {
			throw new InvalidArgumentException(
				sprintf( 'Invalid date part value: "%s". Accepted value is year,month, or day', $part )
			);
		}
	}

	public function getYear(): int {
		return $this->year;
	}

	public function getMonth(): int {
		return $this->month;
	}

	public function getDay(): int {
		return $this->day;
	}

	/**
	 * @deprecated Use yearHasOnlyLastDigitsUnspecified() with getYear(), the number of unspecified year digits
	 */
	public function century(): bool {
		if ( $this->year == 2 && str_ends_with( $this->rawYear, "XX" ) ) {
			return true;
		}

		return false;
	}

	public function monthHasOnlyLastDigitUnspecified(): bool {
		return $this->month === 1 && $this->hasUnspecifiedLastDigit( $this->rawMonth );
	}

	public function dayHasOnlyLastDigitUnspecified(): bool {
		return $this->day === 1 && $this->hasUnspecifiedLastDigit( $this->rawDay );
	}

	private function hasUnspecifiedLastDigit( ?string $raw ): bool {
		return preg_match( '/\dX/', (string)$raw ) === 1;
	}

	/**
	 * The digits of the month, with X for an unspecified one, without the qualifiers written around them
	 */
	public function monthDigits(): ?string {
		return $this->digitsOf( $this->rawMonth );
	}

	/**
	 * The digits of the day, with X for an unspecified one, without the qualifiers written around them
	 */
	public function dayDigits(): ?string {
		return $this->digitsOf( $this->rawDay );
	}

	/**
	 * The sign and digits, without the qualifiers and significant digits written around them
	 */
	private function digitsOf( ?string $raw ): ?string {
		return preg_match( '/[+-]?[\dX]+/', (string)$raw, $digits ) === 1 ? $digits[0] : null;
	}

	public function fullyUnspecifiedYear(): bool {
		return $this->unspecified( 'year' ) && preg_match( '/\d/', (string)$this->rawYear ) === 0;
	}

	public function yearWithUnspecifiedDigitsAsNine(): ?int {
		return $this->specified( 'year' ) ? null : (int)str_replace( 'X', '9', (string)$this->yearDigits() );
	}

	public function yearHasOnlyLastDigitsUnspecified(): bool {
		return $this->unspecified( 'year' ) && preg_match( '/^[+-]?\d+X+$/', (string)$this->yearDigits() ) === 1;
	}

	private function yearDigits(): ?string {
		return $this->digitsOf( $this->rawYear );
	}

	/**
	 * @deprecated Use yearHasOnlyLastDigitsUnspecified() with getYear(), the number of unspecified year digits
	 */
	public function decade(): bool {
		if ( $this->year == 1 && str_ends_with( $this->rawYear, "X" ) ) {
			return true;
		}

		return false;
	}
}