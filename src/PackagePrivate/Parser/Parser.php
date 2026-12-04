<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Parser;

use EDTF\EdtfValue;
use EDTF\Model\ExtDate;
use EDTF\Model\ExtDateTime;
use EDTF\Model\Interval;
use EDTF\Model\IntervalSide;
use EDTF\Model\Qualification;
use EDTF\Model\Season;
use EDTF\Model\Set;
use EDTF\Model\SetElement;
use EDTF\Model\SetElement\OpenSetElement;
use EDTF\Model\SetElement\RangeSetElement;
use EDTF\Model\SetElement\SingleDateSetElement;
use EDTF\Model\UnspecifiedDigit;
use InvalidArgumentException;

/**
 * TODO: there might be cohesive sets of code to extract
 *
 * @internal
 */
final class Parser {

	private const LINE_BREAKS_AND_TABS = "\t\n\v\f\r";

	private readonly ParserValidator $validator;

	public function __construct() {
		$this->validator = new ParserValidator();
	}

	/**
	 * @throws InvalidArgumentException
	 */
	public function createEdtf( string $input ): EdtfValue {
		if ( strpbrk( $input, self::LINE_BREAKS_AND_TABS ) !== false ) {
			throw new InvalidArgumentException( 'EDTF cannot contain line breaks or tabs' );
		}

		if ( preg_match( '/\p{Zs}/u', $input ) === 1 ) {
			throw new InvalidArgumentException( 'EDTF cannot contain spaces' );
		}

		if ( self::isOneBracketedList( $input ) ) {
			return $this->buildSet( $input );
		} elseif ( str_contains( $input, '/' ) ) {
			return $this->buildInterval( $input );
		} elseif ( str_contains( $input, '{' ) || str_contains( $input, '[' ) ) {
			return $this->buildSet( $input );
		}

		$date = $this->parseDate( $input );

		if ( $date->hasTime() ) {
			return $this->buildDateTime( $date );
		} elseif ( $date->yearHasInsignificantDigits() ) {
			return $this->buildSignificantDigitInterval( $date );
		} elseif ( $date->season() !== null ) {
			return $this->buildSeason( $date );
		}
		return $this->buildDate( $date );
	}

	private static function isOneBracketedList( string $input ): bool {
		return preg_match( '/^[\[{][^\]}]*[\]}]$/', $input ) === 1;
	}

	/**
	 * @throws InvalidArgumentException
	 */
	private function parseDate( string $input ): ParsedDate {
		if ( $input === '' ) {
			throw new InvalidArgumentException( "Can't create EDTF from empty string" );
		}

		$date = ParsedDate::fromString( $input );

		if ( $date === null ) {
			throw new InvalidArgumentException(
				ParsedDate::fromString( strtoupper( $input ) ) === null
					? "Invalid edtf format $input"
					: "In $input, letters need to be upper case"
			);
		}

		$messages = $this->validator->getMessages( $date );

		if ( $messages !== [] ) {
			throw new InvalidArgumentException( implode( "\n", $messages ) );
		}

		return $date;
	}

	private function buildDate( ParsedDate $date ): ExtDate {
		return new ExtDate(
			$date->yearWithUnspecifiedDigitsAsZero(),
			$date->monthWithUnspecifiedDigitsAsZero(),
			$date->dayWithUnspecifiedDigitsAsZero(),
			$this->buildQualification( $date ),
			$this->buildUnspecifiedDigit( $date )
		);
	}

	private function buildUnspecifiedDigit( ParsedDate $date ): UnspecifiedDigit {
		return new UnspecifiedDigit( $date->year, $date->month, $date->day );
	}

	private function buildDateTime( ParsedDate $date ): ExtDateTime {
		return new ExtDateTime(
			new ExtDate(
				$date->yearWithUnspecifiedDigitsAsZero(),
				$date->monthWithUnspecifiedDigitsAsZero(),
				$date->dayWithUnspecifiedDigitsAsZero()
			),
			(int)$date->hour,
			(int)$date->minute,
			(int)$date->second,
			$date->tzUtc ?? $date->tzSign,
			$date->tzHour === null ? null : (int)$date->tzHour,
			$date->tzMinute === null ? null : (int)$date->tzMinute
		);
	}

	private function buildSeason( ParsedDate $date ): Season {
		return new Season(
			$date->yearWithUnspecifiedDigitsAsZero() ?? 0,
			(int)$date->season(),
			$this->buildUnspecifiedDigit( $date )
		);
	}

	/**
	 * A qualifier before a component applies to it, and one after a component also to the components before it
	 */
	private function buildQualification( ParsedDate $date ): Qualification {
		return new Qualification(
			self::qualificationOf(
				$date->yearOpenFlag . $date->yearCloseFlag . $date->monthCloseFlag . $date->dayCloseFlag
			),
			self::qualificationOf( $date->monthOpenFlag . $date->monthCloseFlag . $date->dayCloseFlag ),
			self::qualificationOf( $date->dayOpenFlag . $date->dayCloseFlag )
		);
	}

	/**
	 * @param string $qualifiers Those that apply to one component, of which ParserValidator allows at most one
	 */
	private static function qualificationOf( string $qualifiers ): int {
		return match ( $qualifiers ) {
			'?' => Qualification::UNCERTAIN,
			'~' => Qualification::APPROXIMATE,
			'%' => Qualification::UNCERTAIN_AND_APPROXIMATE,
			default => Qualification::UNDEFINED,
		};
	}

	private function buildSet( string $input ): Set {
		preg_match(
			"/(?x)
					 ^(?<openingBracket>[\[\{])
					 (?<value>.*)
					 (?<lastCharacter>.)$
					/",
			$input,
			$matches
		);

		if ( $matches === [] ) {
			throw new InvalidArgumentException(
				sprintf(
					"Can't create Set from '%s' input",
					$input
				)
			);
		}

		$isAllMembers = $matches['openingBracket'] === '{';
		$closingBracket = $isAllMembers ? '}' : ']';

		if ( $matches['lastCharacter'] !== $closingBracket ) {
			throw new InvalidArgumentException(
				"In $input, a set that starts with {$matches['openingBracket']} needs to end with $closingBracket"
			);
		}

		if ( $matches['value'] === '' ) {
			throw new InvalidArgumentException( 'Sets cannot be empty' );
		}

		$elements = array_map(
			$this->setValueToElement( ... ),
			explode( ',', $matches['value'] )
		);

		$this->assertOpenElementsAreAtTheEnds( $elements );

		return new Set( $elements, $isAllMembers );
	}

	/**
	 * @param list<SetElement> $elements
	 */
	private function assertOpenElementsAreAtTheEnds( array $elements ): void {
		$lastIndex = count( $elements ) - 1;

		foreach ( $elements as $index => $element ) {
			if ( !( $element instanceof OpenSetElement ) ) {
				continue;
			}

			if ( !$element->isOpenEnd() && $index !== 0 ) {
				throw new InvalidArgumentException( 'Only the first member of a set can have .. at its start' );
			}

			if ( $element->isOpenEnd() && $index !== $lastIndex ) {
				throw new InvalidArgumentException( 'Only the last member of a set can have .. at its end' );
			}
		}
	}

	private function setValueToElement( string $value ): SetElement {
		if ( $value === '' ) {
			throw new InvalidArgumentException( 'Set members cannot be empty' );
		}

		// A member with an opening bracket is never a date or season, and parsing it would recurse once per level of
		// nesting, which runs out of memory for a deeply nested set.
		if ( strpbrk( $value, '[{' ) !== false ) {
			throw new InvalidArgumentException( 'Sets can only contain dates (without time) and seasons' );
		}

		if ( !str_contains( $value, '..' ) ) {
			return new SingleDateSetElement( $this->parseSetValue( $value ) );
		}

		if ( substr_count( $value, '..' ) > 1 ) {
			throw new InvalidArgumentException( 'Set members can contain .. only once' );
		}

		if ( $value === '..' ) {
			throw new InvalidArgumentException( 'Invalid set element' );
		}

		if ( str_starts_with( $value, '..' ) ) {
			return new OpenSetElement( $this->parseSetValue( substr( $value, 2 ) ), false );
		}

		if ( str_ends_with( $value, '..' ) ) {
			return new OpenSetElement( $this->parseSetValue( substr( $value, 0, -2 ) ), true );
		}

		$position = (int)strrpos( $value, '..' );

		return new RangeSetElement(
			$this->parseSetRangeValue( substr( $value, 0, $position ) ),
			$this->parseSetRangeValue( substr( $value, $position + 2 ) )
		);
	}

	private function parseSetRangeValue( string $setValue ): ExtDate {
		$date = $this->createEdtf( $setValue );

		if ( $date instanceof ExtDate ) {
			return $date;
		}

		if ( $date instanceof Interval && $date->getSignificantDigit() !== null ) {
			throw new InvalidArgumentException( 'Dates in set ranges cannot have significant digits' );
		}

		throw new InvalidArgumentException( 'Ranges in sets can only contain dates' );
	}

	private function parseSetValue( string $setValue ): ExtDate|Season {
		$date = $this->createEdtf( $setValue );

		if ( $date instanceof ExtDate || $date instanceof Season ) {
			return $date;
		}

		throw new InvalidArgumentException( 'Sets can only contain dates (without time) and seasons' );
	}

	private function buildInterval( string $input ): Interval {
		$sides = explode( '/', $input );

		if ( count( $sides ) !== 2 ) {
			throw new InvalidArgumentException( 'Intervals can contain / only once' );
		}

		return new Interval(
			$this->buildDateUsingIntervalMode( $sides[0] ),
			$this->buildDateUsingIntervalMode( $sides[1] )
		);
	}

	private function buildDateUsingIntervalMode( string $dateString ): IntervalSide {
		if ( $dateString === '..' ) {
			return IntervalSide::newOpenInterval();
		}

		if ( $dateString === '' ) {
			return IntervalSide::newUnknownInterval();
		}

		$date = $this->parseDate( $dateString );

		if ( $date->hasTime() ) {
			throw new InvalidArgumentException( 'Interval sides cannot have a time' );
		}

		if ( $date->yearHasInsignificantDigits() ) {
			throw new InvalidArgumentException( 'Interval sides cannot have significant digits' );
		}

		if ( $date->season() !== null ) {
			return IntervalSide::newFromDate( $this->buildSeason( $date ) );
		}

		return IntervalSide::newFromDate( $this->buildDate( $date ) );
	}

	private function buildSignificantDigitInterval( ParsedDate $date ): Interval {
		$mask = $date->significantDigitMask();
		$years = [ (int)str_replace( 'X', '0', $mask ), (int)str_replace( 'X', '9', $mask ) ];

		return new Interval(
			IntervalSide::newFromDate( new ExtDate( min( $years ) ) ),
			IntervalSide::newFromDate( new ExtDate( max( $years ) ) ),
			(int)$date->yearSignificantDigit,
			$date->yearWithUnspecifiedDigitsAsZero()
		);
	}

}
