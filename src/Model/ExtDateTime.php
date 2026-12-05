<?php

declare( strict_types = 1 );

namespace EDTF\Model;

use EDTF\EdtfValue;
use EDTF\PackagePrivate\CoversTrait;
use InvalidArgumentException;
use Override;

class ExtDateTime implements EdtfValue {
	use CoversTrait;

	private readonly int $year;
	private readonly int $month;
	private readonly int $day;
	private readonly ?int $timezoneOffset;

	// TODO: replace 3 time zone fields with 1 required one: int offset or null for local time
	/**
	 * @throws InvalidArgumentException
	 */
	public function __construct(
		private readonly ExtDate $date,
		private readonly int $hour,
		private readonly int $minute,
		private readonly int $second,
		private readonly ?string $tzSign = null,
		private readonly ?int $tzHour = null,
		private readonly ?int $tzMinute = null
	) {
		$year = $date->getYear();
		$month = $date->getMonth();
		$day = $date->getDay();

		if ( $year === null || $month === null || $day === null ) {
			throw new InvalidArgumentException( 'A date-time needs a date with a year, month and day' );
		}

		$this->year = $year;
		$this->month = $month;
		$this->day = $day;
		$this->timezoneOffset = $this->calculateTimeZoneOffset( $tzSign, $tzHour, $tzMinute );
	}

	private function calculateTimeZoneOffset( ?string $tzSign, ?int $tzHour, ?int $tzMinute ): ?int {
		if ( $tzSign === null ) {
			return null;
		}

		if ( $tzSign === 'Z' ) {
			return 0;
		}

		$offset = ( ( $tzHour ?? 0 ) * 60 ) + ( $tzMinute ?? 0 );
		$sign = "+" === $tzSign ? 1 : -1;

		return $offset * $sign;
	}

	public function getHour(): int {
		return $this->hour;
	}

	public function getMinute(): int {
		return $this->minute;
	}

	public function getSecond(): int {
		return $this->second;
	}

	public function getTzSign(): ?string {
		return $this->tzSign;
	}

	public function getTzMinute(): ?int {
		return $this->tzMinute;
	}

	public function getTzHour(): ?int {
		return $this->tzHour;
	}

	/**
	 * Returns time timezone offset in minutes.
	 * 0 for UTC
	 * -60 for UTC-1
	 * null for local time
	 */
	public function getTimezoneOffset(): ?int {
		return $this->timezoneOffset;
	}

	#[Override]
	public function getMax(): int {
		return $this->inOwnTimeZone( $this->date->getMax() );
	}

	#[Override]
	public function getMin(): int {
		return $this->inOwnTimeZone( $this->date->getMin() );
	}

	/**
	 * A date-time without an offset is in local time, whose offset is unknown, so it gets the bounds of its day in UTC.
	 * A limit of the int range stands for a day beyond it, so the offset moves no bound past a limit or off one.
	 */
	private function inOwnTimeZone( int $utcBound ): int {
		$offsetInSeconds = 60 * ( $this->timezoneOffset ?? 0 );

		if ( $utcBound <= PHP_INT_MIN + max( $offsetInSeconds, 0 ) ) {
			return PHP_INT_MIN;
		}

		if ( $utcBound >= PHP_INT_MAX + min( $offsetInSeconds, 0 ) ) {
			return PHP_INT_MAX;
		}

		return $utcBound - $offsetInSeconds;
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

	public function getDate(): ExtDate {
		return $this->date;
	}

	public function iso8601(): string {
		return $this->date->iso8601()
			. sprintf( 'T%02d:%02d:%02d', $this->hour, $this->minute, $this->second )
			. $this->iso8601TimeZoneOffset();
	}

	private function iso8601TimeZoneOffset(): string {
		if ( $this->timezoneOffset === null ) {
			return '';
		}

		$offsetInMinutes = abs( $this->timezoneOffset );

		return sprintf(
			'%s%02d:%02d',
			$this->timezoneOffset < 0 ? '-' : '+',
			intdiv( $offsetInMinutes, 60 ),
			$offsetInMinutes % 60
		);
	}
}