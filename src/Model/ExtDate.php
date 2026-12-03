<?php

declare( strict_types = 1 );

namespace EDTF\Model;

use EDTF\Contracts\HasPrecision;
use EDTF\EdtfValue;
use EDTF\PackagePrivate\Carbon\CarbonFactory;
use EDTF\PackagePrivate\Carbon\DatetimeFactoryException;
use EDTF\PackagePrivate\Carbon\DatetimeFactoryInterface;
use EDTF\PackagePrivate\CoversTrait;
use EDTF\PackagePrivate\PossibleDates;
use RuntimeException;

class ExtDate implements EdtfValue, HasPrecision {
	use CoversTrait;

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
		if ( null === $this->yearWithUnspecifiedDigitsAsZero() ) {
			return 0; // FIXME: this is not correct
		}

		[ $year, $month, $day ] = $this->possibleDates()->earliest();

		try {
			$c = $this->datetimeFactory->create( $year, $month, $day );
			return $c->startOfDay()->getTimestamp();
		}
		catch ( DatetimeFactoryException $e ) {
			throw new RuntimeException( "Can't generate minimum date." );
		}
	}

	/**
	 * The earliest date this date can be, such as -1999-01-01 for -19XX, or null when it has no year
	 */
	public function getEarliestDate(): ?ExtDate {
		if ( null === $this->yearWithUnspecifiedDigitsAsZero() ) {
			return null;
		}

		[ $year, $month, $day ] = $this->possibleDates()->earliest();

		return new self( $year, $month, $day );
	}

	/**
	 * @throws RuntimeException
	 */
	private function calculateMax(): int {
		if ( null === $this->yearWithUnspecifiedDigitsAsZero() ) {
			return 0; // FIXME: this is not correct
		}

		[ $year, $month, $day ] = $this->possibleDates()->latest();

		try {
			$c = $this->datetimeFactory->create( $year, $month, $day );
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

	/**
	 * A date without a year can be in any year, so it reads as year 0, a leap year
	 */
	private function possibleDates(): PossibleDates {
		$yearWithZeros = $this->yearWithUnspecifiedDigitsAsZero() ?? 0;

		return new PossibleDates(
			$yearWithZeros,
			$this->unspecifiedDigit->yearWithUnspecifiedDigitsAsNine() ?? $yearWithZeros,
			self::readings( $this->month, $this->unspecifiedDigit->monthDigits(), 12 ),
			self::readings( $this->day, $this->unspecifiedDigit->dayDigits(), 31 )
		);
	}

	/**
	 * @return int[] For digits with an X, the numbers from 1 to $last they allow; otherwise the number, or with no
	 * number, as for no month or month 00, every number from 1 to $last
	 */
	private static function readings( ?int $number, ?string $digits, int $last ): array {
		if ( $digits !== null && strpos( $digits, 'X' ) !== false ) {
			$pattern = '/^' . str_replace( 'X', '\d', $digits ) . '$/';

			return array_values( array_filter(
				range( 1, $last ),
				fn ( int $reading ): bool => preg_match( $pattern, sprintf( '%02d', $reading ) ) === 1
			) );
		}

		return $number === null ? range( 1, $last ) : [ $number ];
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
