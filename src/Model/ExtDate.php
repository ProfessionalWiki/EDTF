<?php

declare( strict_types = 1 );

namespace EDTF\Model;

use EDTF\Contracts\HasPrecision;
use EDTF\EdtfValue;
use EDTF\PackagePrivate\Carbon\CarbonFactory;
use EDTF\PackagePrivate\Carbon\DatetimeFactoryException;
use EDTF\PackagePrivate\Carbon\DatetimeFactoryInterface;
use EDTF\PackagePrivate\CoversTrait;
use RuntimeException;

class ExtDate implements EdtfValue, HasPrecision {
	use CoversTrait;

	private const MAX_POSSIBLE_MONTH = 12;

	private ?int $year;
	private ?int $month;
	private ?int $day;

	// level 1 props
	private Qualification $qualification;
	private UnspecifiedDigit $unspecifiedDigit;

	private DatetimeFactoryInterface $datetimeFactory;

	// TODO: why are these fields optional?
	// TODO: this is especially weird since ExtDateTime contains an ExtDate, but AFAIK only the first 3 fields make sense there
	public function __construct( ?int $year = null,
		?int $month = null,
		?int $day = null,
		?Qualification $qualification = null,
		?UnspecifiedDigit $unspecified = null
	) {
		$this->month = $month;
		$this->day = $day;
		$this->year = $this->fixedYear( $year );
		$this->qualification = $qualification ?? Qualification::newFullyKnown();
		$this->unspecifiedDigit = $unspecified ?? $this->newUnspecifiedDigit( $year, $month, $day );

		$this->datetimeFactory = new CarbonFactory();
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
	 * @throws RuntimeException
	 */
	public function getMin(): int {
		return $this->calculateMin();
	}

	/**
	 * @throws RuntimeException
	 */
	public function getMax(): int {
		return $this->calculateMax();
	}

	/**
	 * @throws RuntimeException
	 */
	private function calculateMin(): int {
		$earliestYear = $this->getEarliestYear();

		if ( null === $earliestYear ) {
			return 0; // FIXME: this is not correct
		}

		$minMonth = $this->month ?? 1;
		$minDay = $this->day ?? 1;

		try {
			$c = $this->datetimeFactory->create( $earliestYear, $minMonth, $minDay );
			return $c->startOfDay()->getTimestamp();
		}
		catch ( DatetimeFactoryException $e ) {
			throw new RuntimeException( "Can't generate minimum date." );
		}
	}

	/**
	 * The year of the earliest date this date can be, such as -1999 for -19XX
	 */
	public function getEarliestYear(): ?int {
		$yearWithZeros = $this->yearWithUnspecifiedDigitsAsZero();

		return null === $yearWithZeros ? null : min( $this->yearReadings( $yearWithZeros ) );
	}

	/**
	 * @throws RuntimeException
	 */
	private function calculateMax(): int {
		$yearWithZeros = $this->yearWithUnspecifiedDigitsAsZero();

		if ( null === $yearWithZeros ) {
			return 0; // FIXME: this is not correct
		}

		try {
			$maxYear = max( $this->yearReadings( $yearWithZeros ) );
			$maxMonth = $this->resolveMaxMonth();
			$maxDay = $this->resolveMaxDay( $maxYear, $maxMonth );

			$c = $this->datetimeFactory->create( $maxYear, $maxMonth, $maxDay );
			return $c->endOfDay()->getTimestamp();
		}
		catch ( DatetimeFactoryException $e ) {
			throw new RuntimeException( "Can't generate max value" );
		}
	}

	/**
	 * A fully unspecified year is null when the date has a month or day
	 */
	private function yearWithUnspecifiedDigitsAsZero(): ?int {
		return $this->unspecifiedDigit->fullyUnspecifiedYear() ? 0 : $this->year;
	}

	/**
	 * @return int[] The year with its unspecified digits read as 0 and as 9, or for 29 February as the leap year
	 * nearest to 9 that they allow
	 */
	private function yearReadings( int $yearWithZeros ): array {
		$yearWithNines = $this->unspecifiedDigit->yearWithUnspecifiedDigitsAsNine() ?? $yearWithZeros;

		if ( $this->month === 2 && $this->day === 29 ) {
			$yearWithNines = $this->leapYearFrom( $yearWithNines, $yearWithZeros );
		}

		return [ $yearWithZeros, $yearWithNines ];
	}

	/**
	 * Steps from the given reading towards the year with its unspecified digits as 0, which the parser has checked
	 * to be a leap year, by the place of the lowest unspecified digit
	 */
	private function leapYearFrom( int $year, int $yearWithZeros ): int {
		$difference = abs( $year - $yearWithZeros );

		if ( $difference === 0 ) {
			return $year;
		}

		$step = 1;

		for ( $places = intdiv( $difference, 9 ); $places % 10 === 0; $places = intdiv( $places, 10 ) ) {
			$step *= 10;
		}

		for ( ; $year !== $yearWithZeros; $year += $year > $yearWithZeros ? -$step : $step ) {
			if ( $year % 4 === 0 && ( $year % 100 !== 0 || $year % 400 === 0 ) ) {
				return $year;
			}
		}

		return $year;
	}

	private function resolveMaxMonth(): int {
		if ( $this->unspecifiedDigit->unspecified( 'month' ) ) {
			$uLen = $this->unspecifiedDigit->getMonth();

			if ( $this->isUnspecifiedInSecondTen( $uLen, $this->month ) || $this->isFullyUnspecified( $uLen ) ) {
				return self::MAX_POSSIBLE_MONTH;
			}

			return 9;
		}

		return $this->month ?? self::MAX_POSSIBLE_MONTH;
	}

	/**
	 * @throws DatetimeFactoryException
	 */
	private function resolveMaxDay( $year, $month ): int {
		$lastDayOfMonth = $this->maxDaysInMonth( $year, $month );

		if ( $this->unspecifiedDigit->unspecified( 'day' ) ) {
			$uLen = $this->unspecifiedDigit->getDay();

			// If ....-..-0X
			if ( $this->isUnspecifiedInFirstTen( $uLen, $this->day ) ) {
				return 9;
			}

			// If ....-..-1X
			if ( $this->isUnspecifiedInSecondTen( $uLen, $this->day ) ) {
				return 19;
			}

			// If ....-02-2X. Check for February, because it can have 28 days
			if ( $this->isUnspecifiedInThirdTen( $uLen, $this->day ) ) {
				return $this->isFebruary( $month ) ? $lastDayOfMonth : 29;
			}

			// If ....-..-XX
			return $lastDayOfMonth;
		}

		return null === $this->day ? $lastDayOfMonth : $this->day;
	}

	/**
	 * This function is applicable for 2-digits placeholders (month, day).
	 * Means that decimal: 0 < n < 10
	 *
	 * 1987-0X-12, 2000-09-0X - true
	 * 1902-XX-12, 2001-11-2X, 2000-01-1X - false
	 *
	 * @param int $uLen Unspecified decimals length (number of "X" chars in input string)
	 * @param mixed $value Resolved EDTF month (day) value
	 *
	 * @return bool
	 */
	private function isUnspecifiedInFirstTen( int $uLen, $value ): bool {
		return $uLen == 1 && $value == 0;
	}

	/**
	 * This function is applicable for 2-digits placeholders (month, day).
	 * Means that decimal: 10 <= n < 20
	 *
	 * 1987-1X-12, 2000-09-1X - true
	 * 1902-XX-12, 2001-11-2X, 2000-01-XX - false
	 *
	 * @param int $uLen Unspecified decimals length (number of "X" chars in input string)
	 * @param mixed $value Resolved EDTF month (day) value
	 *
	 * @return bool
	 */
	private function isUnspecifiedInSecondTen( int $uLen, $value ): bool {
		return $uLen == 1 && $value == 10;
	}

	/**
	 * This function is applicable for 2-digits placeholders (month, day).
	 * Means that decimal: 20 <= n < 30
	 *
	 * 1987-2X-12, 2000-09-2X - true
	 * 1902-XX-12, 2001-11-1X, 2000-01-0X - false
	 *
	 * @param int $uLen Unspecified decimals length (number of "X" chars in input string)
	 * @param mixed $value Resolved EDTF month (day) value
	 *
	 * @return bool
	 */
	private function isUnspecifiedInThirdTen( int $uLen, $value ): bool {
		return $uLen == 1 && $value == 20;
	}

	/**
	 * This function is applicable for 2-digits placeholders (month, day).
	 * Means that decimal placeholder is XX
	 *
	 * 1990-XX-25, 1996-11-XX - true
	 * 2010-1X-10, 2005-11-1X - false
	 *
	 * @param int $uLen Unspecified decimals length (number of "X" chars in input string)
	 *
	 * @return bool
	 */
	private function isFullyUnspecified( int $uLen ): bool {
		return $uLen == 2;
	}

	private function isFebruary( int $month ): bool {
		return $month == 2;
	}

	/**
	 * @throws DatetimeFactoryException
	 */
	private function maxDaysInMonth( int $year, int $month ): int {
		$c = $this->datetimeFactory->create( $year, $month );

		return $c->lastOfMonth()->day;
	}

	/**
	 * @deprecated
	 */
	public function uncertain(): bool {
		return $this->isUncertain();
	}

	public function isUncertain(): bool {
		return $this->qualification->isUncertain();
	}

	/**
	 * @deprecated
	 */
	public function approximate(): bool {
		return $this->isApproximate();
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
	 * A month with only its last digit unspecified, such as 0X, counts as given, although its value is null
	 */
	private function hasMonth(): bool {
		return $this->month !== null || $this->unspecifiedDigit->monthHasOnlyLastDigitUnspecified();
	}

	private function hasDay(): bool {
		return $this->day !== null || $this->unspecifiedDigit->dayHasOnlyLastDigitUnspecified();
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

	public function setDatetimeFactory( DatetimeFactoryInterface $factory ): void {
		$this->datetimeFactory = $factory;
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
