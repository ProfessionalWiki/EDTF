<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Parser;

/**
 * A date that matches PATTERN, with the named groups of the match: null for a group the date does not have,
 * and an empty string for a qualifier it does not have
 *
 * @internal
 */
final class ParsedDate {

	private const PATTERN = <<<'REGEX'
		/^(?<year>
			(?<yearOpenFlag>[~?%]{0,1})
			Y?
			(?<yearNum>
				[+-]?
				(?:
					\d+E\d+         # exponential form
					|[0-9X]*        # decimal form
				)
			)
			(?:S
				(?<yearSignificantDigit>\d+)
			)?
			(?<yearCloseFlag>[~%?]{0,1})
		)
		(?:-
			(?<month>
				(?<monthOpenFlag>[~?%]{0,1})
				(?<monthNum>1[0-9X]|0[1-9X]|X[0-9X]|[2-9][0-9])
				(?<monthCloseFlag>[~?%]{0,1})
			)
			(?:-
				(?<day>
					(?<dayOpenFlag>[~?%]{0,1})
					(?<dayNum>0[1-9X]|[12X][0-9X]|3[01X])
				)
				(?<dayCloseFlag>[~?%]{0,1})
				(?:T
					(?<hour>2[0-3]|[01][0-9]):
					(?<minute>[0-5][0-9]):
					(?<second>[0-5][0-9])
					(?:
						(?<tzUtc>Z)|
						(?<tzSign>[+-])
						(?<tzHour>[01][0-9])
						(?::
							(?<tzMinute>[0-5][0-9])
						)?
					)?
				)?
			)?
		)?$
		/x
		REGEX;

	private function __construct(
		public readonly string $input,
		public readonly string $year,
		public readonly string $yearOpenFlag,
		public readonly string $yearNum,
		public readonly ?string $yearSignificantDigit,
		public readonly string $yearCloseFlag,
		public readonly ?string $month,
		public readonly string $monthOpenFlag,
		public readonly ?string $monthNum,
		public readonly string $monthCloseFlag,
		public readonly ?string $day,
		public readonly string $dayOpenFlag,
		public readonly ?string $dayNum,
		public readonly string $dayCloseFlag,
		public readonly ?string $hour,
		public readonly ?string $minute,
		public readonly ?string $second,
		public readonly ?string $tzUtc,
		public readonly ?string $tzSign,
		public readonly ?string $tzHour,
		public readonly ?string $tzMinute
	) {
	}

	/**
	 * @return ?self Null if the input does not match PATTERN
	 */
	public static function fromString( string $input ): ?self {
		if ( preg_match( self::PATTERN, $input, $groups, PREG_UNMATCHED_AS_NULL ) !== 1 ) {
			return null;
		}

		return new self(
			input: $input,
			year: $groups['year'],
			yearOpenFlag: $groups['yearOpenFlag'],
			yearNum: $groups['yearNum'],
			yearSignificantDigit: $groups['yearSignificantDigit'],
			yearCloseFlag: $groups['yearCloseFlag'],
			month: $groups['month'],
			monthOpenFlag: (string)$groups['monthOpenFlag'],
			monthNum: $groups['monthNum'],
			monthCloseFlag: (string)$groups['monthCloseFlag'],
			day: $groups['day'],
			dayOpenFlag: (string)$groups['dayOpenFlag'],
			dayNum: $groups['dayNum'],
			dayCloseFlag: (string)$groups['dayCloseFlag'],
			hour: $groups['hour'],
			minute: $groups['minute'],
			second: $groups['second'],
			tzUtc: $groups['tzUtc'],
			tzSign: $groups['tzSign'],
			tzHour: $groups['tzHour'],
			tzMinute: $groups['tzMinute']
		);
	}

	public function hasTime(): bool {
		return $this->hour !== null;
	}

	/**
	 * The number after the year if it is above 12 and no day follows, which only a season can be
	 */
	public function season(): ?int {
		$number = $this->monthWithUnspecifiedDigitsAsZero();

		return $this->day === null && $number > 12 ? $number : null;
	}

	/**
	 * @return ?int Null if the year has no digit other than X
	 */
	public function yearWithUnspecifiedDigitsAsZero(): ?int {
		if ( strpbrk( $this->yearNum, '0123456789' ) === false ) {
			return null;
		}

		return YearNumber::toInt( str_replace( 'X', '0', $this->yearNum ) );
	}

	/**
	 * @return ?int Null if there is no month or it reads as 0
	 */
	public function monthWithUnspecifiedDigitsAsZero(): ?int {
		return self::withUnspecifiedDigitsAsZero( $this->monthNum );
	}

	/**
	 * @return ?int Null if there is no day or it reads as 0
	 */
	public function dayWithUnspecifiedDigitsAsZero(): ?int {
		return self::withUnspecifiedDigitsAsZero( $this->dayNum );
	}

	private static function withUnspecifiedDigitsAsZero( ?string $digits ): ?int {
		$number = (int)str_replace( 'X', '0', (string)$digits );

		return $number === 0 ? null : $number;
	}

	public function yearHasInsignificantDigits(): bool {
		return $this->yearSignificantDigit !== null && (int)$this->yearSignificantDigit < strlen( $this->yearDigits() );
	}

	/**
	 * The digits of the year without its sign, X and leading zeros included; for a year in exponential form, the digits
	 * of the year it stands for, which are exact for a year in the accepted range
	 */
	public function yearDigits(): string {
		if ( str_contains( $this->yearNum, 'E' ) ) {
			return ltrim( (string)YearNumber::toInt( $this->yearNum ), '-' );
		}

		return ltrim( $this->yearNum, '-' );
	}

	/**
	 * The sign and digits of the year, with the digits after the significant ones as X
	 */
	public function significantDigitMask(): string {
		$digits = $this->yearDigits();
		$sign = str_starts_with( $this->yearNum, '-' ) ? '-' : '';

		return $sign . str_pad( substr( $digits, 0, (int)$this->yearSignificantDigit ), strlen( $digits ), 'X' );
	}

}
