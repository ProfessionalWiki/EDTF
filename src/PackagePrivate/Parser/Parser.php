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
 * TODO: there might be cohesive sets of code to extract, for instance QualificationParser
 * TODO: remove public getters if they are not needed (likely most are not)
 *
 * @internal
 */
class Parser {

	private const LINE_BREAKS_AND_TABS = "\t\n\v\f\r";

	private static string $regexPattern = '';

	private string $input = "";
	private array $matches = [];
	private RegexMatchesMapper $mapper;
	private ParsedData $parsedData;

	public function __construct() {
		$this->mapper = new RegexMatchesMapper();
	}

	public function parse( string $input ): self {
		if ( $input === '' ) {
			throw new InvalidArgumentException( "Can't create EDTF from empty string" );
		}

		$this->input = $input;

		preg_match( $this->getRegexPattern(), $input, $matches );

		if ( $matches === [] && preg_match( $this->getRegexPattern(), strtoupper( $input ) ) === 1 ) {
			throw new InvalidArgumentException( "In $input, letters need to be upper case" );
		}

		$this->parsedData = $this->mapper->mapMatchesToObject( $matches );

		$this->matches = $matches;

		$validator = new ParserValidator( $this );
		if ( !$validator->isValid() ) {
			throw new InvalidArgumentException( $validator->getMessages() );
		}
		return $this;
	}

	private function getRegexPattern(): string {
		if ( self::$regexPattern === '' ) {
			self::$regexPattern = '/' . file_get_contents( __DIR__ . '/../../../config/regex.txt' ) . '/';
		}

		return self::$regexPattern;
	}

	public function getParsedData(): ParsedData {
		return $this->parsedData;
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
		} elseif ( false !== strpos( $input, '/' ) ) {
			return $this->buildInterval( $input );
		} elseif ( false !== strpos( $input, '{' ) || false !== strpos( $input, '[' ) ) {
			return $this->buildSet( $input );
		}

		$this->parse( $input );

		$date = $this->parsedData->getDate();
		$time = $this->parsedData->getTime();

		if ( $time->getHour() !== null ) {
			return $this->buildDateTime();
		} elseif ( $this->yearHasInsignificantDigits() ) {
			return $this->createSignificantDigitInterval();
		} elseif ( $date->getSeason() !== 0 ) {
			return $this->buildSeason();
		}
		return $this->buildDate();
	}

	private static function isOneBracketedList( string $input ): bool {
		return preg_match( '/^[\[{][^\]}]*[\]}]$/', $input ) === 1;
	}

	private function buildDate(): ExtDate {
		$date = $this->parsedData->getDate();

		return new ExtDate(
			$date->getYearNum(),
			$date->getMonthNum(),
			$date->getDayNum(),
			$this->buildQualification(),
			$this->buildUnspecifiedDigit()
		);
	}

	private function buildUnspecifiedDigit(): UnspecifiedDigit {
		$date = $this->parsedData->getDate();

		return new UnspecifiedDigit(
			$date->getRawYear(),
			$date->getRawMonth(),
			$date->getRawDay()
		);
	}

	private function buildDateTime(): ExtDateTime {
		$timezone = $this->parsedData->getTimezone();
		$date = $this->parsedData->getDate();
		$time = $this->parsedData->getTime();

		$tzSign = "Z" == $timezone->getTzUtc() ? "Z" : $timezone->getTzSign();

		return new ExtDateTime(
			new ExtDate(
				$date->getYearNum(),
				$date->getMonthNum(),
				$date->getDayNum()
			),
			$time->getHour(),
			$time->getMinute(),
			$time->getSecond(),
			$tzSign,
			$timezone->getTzHour(),
			$timezone->getTzMinute()
		);
	}

	private function buildSeason(): Season {
		$date = $this->parsedData->getDate();
		return new Season( $date->getYearNum() ?? 0, $date->getSeason(), $this->buildUnspecifiedDigit() );
	}

	private function buildQualification(): Qualification {
		// TODO: use fields directly

		$qualification = $this->parsedData->getQualification();

		$year = Qualification::UNDEFINED;
		$month = Qualification::UNDEFINED;
		$day = Qualification::UNDEFINED;

		if ( !is_null( $qualification->getYearCloseFlag() )
			|| !is_null( $qualification->getMonthCloseFlag() )
			|| !is_null( $qualification->getDayCloseFlag() )
		) {
			$includeYear = false;
			$includeMonth = false;
			$includeDay = false;
			$q = Qualification::UNDEFINED;

			if ( !is_null( $qualification->getYearCloseFlag() ) ) {
				// applied only to year
				$includeYear = true;
				$q = self::genQualificationValue( $qualification->getYearCloseFlag() );
			} elseif ( !is_null( $qualification->getMonthCloseFlag() ) ) {
				// applied only to year, and month
				$includeYear = true;
				$includeMonth = true;
				$q = self::genQualificationValue( $qualification->getMonthCloseFlag() );
			} elseif ( !is_null( $qualification->getDayCloseFlag() ) ) {
				// applied to year, month, and day
				$includeYear = true;
				$includeMonth = true;
				$includeDay = true;
				$q = self::genQualificationValue( $qualification->getDayCloseFlag() );
			}

			$year = $includeYear ? $q : $year;
			$month = $includeMonth ? $q : $month;
			$day = $includeDay ? $q : $day;
		}

		// handle level 2 qualification
		if ( !is_null( $qualification->getYearOpenFlag() ) ) {
			$year = self::genQualificationValue( $qualification->getYearOpenFlag() );
		}
		if ( !is_null( $qualification->getMonthOpenFlag() ) ) {
			$month = self::genQualificationValue( $qualification->getMonthOpenFlag() );
		}
		if ( !is_null( $qualification->getDayOpenFlag() ) ) {
			$day = self::genQualificationValue( $qualification->getDayOpenFlag() );
		}
		return new Qualification( $year, $month, $day );
	}

	// TODO
	private static array $map = [
		'%' => Qualification::UNCERTAIN_AND_APPROXIMATE,
		'?' => Qualification::UNCERTAIN,
		'~' => Qualification::APPROXIMATE,
	];

	// TODO
	private static function genQualificationValue( string $flag ): int {
		return (int)self::$map[$flag];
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
			fn ( string $value ) =>  $this->setValueToElement( $value ),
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

		// ..1760-12-03
		if ( preg_match( '/^\.\.(.+)/', $value, $matches ) ) {
			return new OpenSetElement( $this->parseSetValue( $matches[1] ), false );
		}

		// 1760-12-03..
		if ( preg_match( '/(.+)\.\.$/', $value, $matches ) ) {
			return new OpenSetElement( $this->parseSetValue( $matches[1] ), true );
		}

		// 2000..2021
		if ( preg_match( '/(.+)\.\.(.+)/', $value, $matches ) ) {
			return new RangeSetElement(
				$this->parseSetRangeValue( $matches[1] ),
				$this->parseSetRangeValue( $matches[2] )
			);
		}

		throw new InvalidArgumentException( 'Invalid set element' );
	}

	private function parseSetRangeValue( string $setValue ): ExtDate {
		$date = ( new Parser() )->createEdtf( $setValue);

		if ( $date instanceof ExtDate ) {
			return $date;
		}

		if ( $date instanceof Interval && $date->getSignificantDigit() !== null ) {
			throw new InvalidArgumentException( 'Dates in set ranges cannot have significant digits' );
		}

		throw new InvalidArgumentException( 'Ranges in sets can only contain dates' );
	}

	/**
	 * @return ExtDate|Season
	 */
	private function parseSetValue( string $setValue ) {
		$date = ( new Parser() )->createEdtf( $setValue );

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

		$parser = new Parser();
		$parser->parse( $dateString );

		if ( $parser->getParsedData()->getTime()->getHour() !== null ) {
			throw new InvalidArgumentException( 'Interval sides cannot have a time' );
		}

		if ( $parser->yearHasInsignificantDigits() ) {
			throw new InvalidArgumentException( 'Interval sides cannot have significant digits' );
		}

		$date = $parser->getParsedData()->getDate();

		if ( $date->getSeason() !== 0 ) {
			return IntervalSide::newFromDate( $parser->buildSeason() );
		}

		return IntervalSide::newFromDate( $parser->buildDate() );
	}

	private function yearHasInsignificantDigits(): bool {
		$significantDigits = $this->parsedData->getDate()->getYearSignificantDigit();

		return $significantDigits !== null && $significantDigits < strlen( $this->getYearDigits() );
	}

	/**
	 * The digits of the year without its sign, X and leading zeros included; for a year in exponential form, the digits
	 * of the year it stands for
	 */
	public function getYearDigits(): string {
		if ( strpos( $this->yearNum(), 'E' ) !== false ) {
			return ltrim( (string)$this->parsedData->getDate()->getYearNum(), '-' );
		}

		return ltrim( $this->yearNum(), '-' );
	}

	private function yearNum(): string {
		return (string)( $this->matches['yearNum'] ?? '' );
	}

	private function createSignificantDigitInterval(): Interval {
		$date = $this->parsedData->getDate();
		$mask = $this->significantDigitMask();
		$years = [ (int)str_replace( 'X', '0', $mask ), (int)str_replace( 'X', '9', $mask ) ];

		return new Interval(
			IntervalSide::newFromDate( new ExtDate( min( $years ) ) ),
			IntervalSide::newFromDate( new ExtDate( max( $years ) ) ),
			(int)$date->getYearSignificantDigit(),
			$date->getYearNum()
		);
	}

	/**
	 * The year with its unspecified digits, and those after its significant digits, read as 9. A float, since an int
	 * cast reads an exponent beyond float, such as 1E400, as 0.
	 */
	public function getYearWithNines(): float {
		$year = $this->yearHasInsignificantDigits() ? $this->significantDigitMask() : $this->yearNum();

		return (float)str_replace( 'X', '9', $year );
	}

	/**
	 * The sign and digits of the year, with the digits after the significant ones as X
	 */
	private function significantDigitMask(): string {
		$significantDigits = (int)$this->parsedData->getDate()->getYearSignificantDigit();
		$digits = $this->getYearDigits();
		$sign = strpos( $this->yearNum(), '-' ) === 0 ? '-' : '';

		return $sign . str_pad( substr( $digits, 0, $significantDigits ), strlen( $digits ), 'X' );
	}

	public function getMatches(): array {
		return $this->matches;
	}

	public function getInput(): string {
		return $this->input;
	}
}