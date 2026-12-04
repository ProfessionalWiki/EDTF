<?php

declare( strict_types = 1 );

namespace EDTF\Model;

use EDTF\Contracts\HasPrecision;
use EDTF\EdtfValue;
use EDTF\PackagePrivate\Calendar;
use EDTF\PackagePrivate\CoversTrait;
use EDTF\PackagePrivate\PossibleDates;
use InvalidArgumentException;

class ExtDate implements EdtfValue, HasPrecision {
	use CoversTrait;

	private readonly ?int $year;

	// level 1 props
	private readonly Qualification $qualification;
	private readonly UnspecifiedDigit $unspecifiedDigit;

	// TODO: why are these fields optional?
	// TODO: this is especially weird since ExtDateTime contains an ExtDate, but AFAIK only the first 3 fields make sense there
	/**
	 * @throws InvalidArgumentException
	 */
	public function __construct( ?int $year = null,
		private readonly ?int $month = null,
		private readonly ?int $day = null,
		?Qualification $qualification = null,
		?UnspecifiedDigit $unspecified = null
	) {
		self::assertIsInRange( $year, -PHP_INT_MAX, PHP_INT_MAX, 'year' );
		self::assertIsInRange( $month, 1, 12, 'month' );
		self::assertIsInRange( $day, 1, 31, 'day' );

		$this->year = $this->fixedYear( $year );
		$this->qualification = $qualification ?? Qualification::newFullyKnown();
		$this->unspecifiedDigit = $unspecified ?? $this->newUnspecifiedDigit( $year, $month, $day );

		if ( !$this->hasDayInSomeMonth() ) {
			throw new InvalidArgumentException( "Day $day is not in any month and year the date's digits allow" );
		}
	}

	private static function assertIsInRange( ?int $number, int $first, int $last, string $name ): void {
		if ( $number !== null && ( $number < $first || $number > $last ) ) {
			throw new InvalidArgumentException( "The $name needs to be from $first to $last, not $number" );
		}
	}

	private function newUnspecifiedDigit( ?int $year, ?int $month, ?int $day ): UnspecifiedDigit {
		return new UnspecifiedDigit(
			$year === null ? null : (string)$year,
			$month === null ? null : str_pad( (string)$month, 2, '0', STR_PAD_LEFT ),
			$day === null ? null : str_pad( (string)$day, 2, '0', STR_PAD_LEFT ),
		);
	}

	private function fixedYear( ?int $year ): ?int {
		if ( is_int( $year ) ) {
			return $year;
		}

		return $this->month === null && $this->day === null ? 0 : null;
	}

	/**
	 * Every month has days 1 to 28. A later day, with its unspecified digits read as 0, is the earliest its digits
	 * allow.
	 */
	private function hasDayInSomeMonth(): bool {
		if ( $this->day === null || $this->day <= 28 ) {
			return true;
		}

		if ( $this->year !== null && $this->month !== null
			&& $this->unspecifiedDigit->specified( 'year' ) && $this->unspecifiedDigit->specified( 'month' )
		) {
			return $this->day <= Calendar::daysInMonth( $this->year, $this->month );
		}

		return PossibleDates::someMonthHasDay( $this->monthReadings(), $this->day, ...$this->possibleYears() );
	}

	public function getMin(): int {
		$year = $this->yearWithUnspecifiedDigitsAsZero();

		if ( $year === null || $this->unspecifiedDigit->unspecified() ) {
			return Calendar::startOfDay( ...$this->possibleDates()->earliest() );
		}

		return Calendar::startOfDay( $year, $this->month ?? 1, $this->day ?? 1 );
	}

	public function getMax(): int {
		$year = $this->yearWithUnspecifiedDigitsAsZero();

		if ( $year === null || $this->unspecifiedDigit->unspecified() ) {
			return Calendar::endOfDay( ...$this->possibleDates()->latest() );
		}

		$month = $this->month ?? 12;

		return Calendar::endOfDay( $year, $month, $this->day ?? Calendar::daysInMonth( $year, $month ) );
	}

	/**
	 * A fully unspecified year is null when the date has a month or day
	 */
	private function yearWithUnspecifiedDigitsAsZero(): ?int {
		return $this->unspecifiedDigit->fullyUnspecifiedYear() ? 0 : $this->year;
	}

	/**
	 * @return int[] The months this date can be in, earliest first
	 */
	public function getPossibleMonths(): array {
		return $this->possibleDates()->months();
	}

	/**
	 * @return int[] The days this date can be on in any of its months, earliest first
	 */
	public function getPossibleDays(): array {
		return $this->possibleDates()->days();
	}

	/**
	 * @return int[] The days of the given month this date can be on, earliest first
	 */
	public function getPossibleDaysOfMonth( int $month ): array {
		return $this->possibleDates()->daysOf( $month );
	}

	private function possibleDates(): PossibleDates {
		[ $yearWithZeros, $yearWithNines ] = $this->possibleYears();

		return new PossibleDates(
			$yearWithZeros,
			$yearWithNines,
			$this->monthReadings(),
			self::readings( $this->day, $this->unspecifiedDigit->dayDigits(), 31 )
		);
	}

	/**
	 * A date with a month or day but no year reads as one whose year is fully unspecified, XXXX: from 0 to 9999
	 *
	 * @return int[] The year with its unspecified digits read as 0, and as 9
	 */
	private function possibleYears(): array {
		$yearWithZeros = $this->yearWithUnspecifiedDigitsAsZero();
		$yearWithNines = $this->unspecifiedDigit->yearWithUnspecifiedDigitsAsNine() ?? $yearWithZeros;

		return [ $yearWithZeros ?? 0, $yearWithNines ?? 9999 ];
	}

	/**
	 * @return int[]
	 */
	private function monthReadings(): array {
		return self::readings( $this->month, $this->unspecifiedDigit->monthDigits(), 12 );
	}

	/**
	 * @return int[] For digits with an X, the numbers from 1 to $last they allow; otherwise the number, or with no
	 * number, as for no month or month 00, every number from 1 to $last
	 */
	private static function readings( ?int $number, ?string $digits, int $last ): array {
		if ( $digits !== null && str_contains( $digits, 'X' ) ) {
			$pattern = '/^' . str_replace( 'X', '\d', $digits ) . '$/';

			return array_values( array_filter(
				range( 1, $last ),
				static fn ( int $reading ): bool => preg_match( $pattern, sprintf( '%02d', $reading ) ) === 1
			) );
		}

		return $number === null ? range( 1, $last ) : [ $number ];
	}

	public function isUncertain(): bool {
		return $this->qualification->isUncertain();
	}

	public function isApproximate(): bool {
		return $this->qualification->isApproximate();
	}

	public function unspecified( ?string $part = null ): bool {
		return $this->unspecifiedDigit->unspecified( $part );
	}

	public function getQualification(): Qualification {
		return $this->qualification;
	}

	public function isUniformlyQualified(): bool {
		return $this->qualification->isUniform() // 2004-06-11? and ?2004-?06-?11
			|| ( $this->qualification->monthAndYearHaveTheSameQualification() && !$this->hasDay() ) // 2004-06? and ?2004-?06
			|| ( !$this->hasMonth() && !$this->hasDay() ); // 1984?
	}

	/**
	 * A month with one unspecified digit, such as 0X or X0, counts as given, although its value can be null
	 */
	private function hasMonth(): bool {
		return $this->month !== null || $this->unspecifiedDigit->getMonth() === 1;
	}

	private function hasDay(): bool {
		return $this->day !== null || $this->unspecifiedDigit->getDay() === 1;
	}

	public function getUnspecifiedDigit(): UnspecifiedDigit {
		return $this->unspecifiedDigit;
	}

	public function getYear(): ?int {
		return $this->year;
	}

	public function getMonth(): ?int {
		return $this->month;
	}

	public function getDay(): ?int {
		return $this->day;
	}

	public function precision(): int {
		if ( $this->hasDay() ) {
			return self::PRECISION_DAY;
		}

		if ( $this->hasMonth() ) {
			return self::PRECISION_MONTH;
		}

		return self::PRECISION_YEAR;
	}

	public function precisionAsString(): string {
		return [
			self::PRECISION_DAY => 'day',
			self::PRECISION_MONTH => 'month',
			self::PRECISION_YEAR => 'year',
		][$this->precision()];
	}

	public function iso8601(): string {
		if ( $this->hasUnknownYear() ) {
			return '';
		}

		$iso = sprintf( '%s%04d', $this->year < 0 ? '-' : '', abs( $this->year ) );
		if ( $this->month ) {
			$iso .= '-' . sprintf( "%02s", $this->month );
			if ( $this->day ) {
				$iso .= '-' . sprintf( "%02s", $this->day );
			}
		}

		return $iso;
	}

	/**
	 * A fully unspecified year, such as XXXX, is stored as 0 when the date has no month or day
	 */
	private function hasUnknownYear(): bool {
		return $this->year === null || $this->unspecifiedDigit->fullyUnspecifiedYear();
	}
}
