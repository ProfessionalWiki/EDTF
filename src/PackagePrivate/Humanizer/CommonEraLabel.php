<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Humanizer;

use EDTF\EdtfValue;
use EDTF\Model\ExtDate;
use EDTF\Model\Interval;
use EDTF\Model\Season;
use EDTF\Model\Set;
use EDTF\Model\SetElement;
use EDTF\Model\SetElement\OpenSetElement;
use EDTF\Model\SetElement\RangeSetElement;
use EDTF\Model\SetElement\SingleDateSetElement;
use EDTF\Model\UnspecifiedDigit;

/**
 * Whether the years of a humanization from year 1 on read with their era, CE: when it also holds a year before year 1,
 * so that the eras are told apart, a decade of years 10 to 99, which without its era reads as a modern decade, or a
 * month of a year from 1 to 31, which without its era reads as a day of that month
 */
final class CommonEraLabel {

	public static function isNeededFor( EdtfValue $value ): bool {
		$holdsYearBeforeYearOne = false;
		$holdsYearFromYearOne = false;

		foreach ( self::datesOf( $value ) as $date ) {
			$year = $date->getYear();
			$unspecifiedDigit = $date->getUnspecifiedDigit();

			if ( $year === null ) {
				continue;
			}

			if ( self::isDecadeOfYears10To99( $year, $unspecifiedDigit ) || self::isMonthOfYear1To31( $date, $year ) ) {
				return true;
			}

			if ( $year >= 1 ) {
				$holdsYearFromYearOne = true;
				continue;
			}

			if ( $unspecifiedDigit->fullyUnspecifiedYear() ) {
				continue;
			}

			[ $earliestYear, $latestYear ] = self::yearsRead( $year, $unspecifiedDigit );
			$holdsYearBeforeYearOne = $holdsYearBeforeYearOne || $earliestYear <= 0;
			$holdsYearFromYearOne = $holdsYearFromYearOne || $latestYear >= 1;
		}

		return $holdsYearBeforeYearOne && $holdsYearFromYearOne;
	}

	/**
	 * @return list<ExtDate|Season>
	 */
	private static function datesOf( EdtfValue $value ): array {
		if ( $value instanceof ExtDate || $value instanceof Season ) {
			return [ $value ];
		}

		if ( $value instanceof Interval ) {
			return array_merge(
				$value->hasStartDate() ? [ $value->getStartDate() ] : [],
				$value->hasEndDate() ? [ $value->getEndDate() ] : []
			);
		}

		if ( $value instanceof Set ) {
			return array_merge( ...array_map( self::datesOfSetElement( ... ), $value->getElements() ) );
		}

		return [];
	}

	/**
	 * @return list<ExtDate|Season>
	 */
	private static function datesOfSetElement( SetElement $element ): array {
		if ( $element instanceof RangeSetElement ) {
			return [ $element->getStart(), $element->getEnd() ];
		}

		if ( $element instanceof SingleDateSetElement || $element instanceof OpenSetElement ) {
			return [ $element->getDate() ];
		}

		return [];
	}

	private static function isDecadeOfYears10To99( int $year, UnspecifiedDigit $unspecifiedDigit ): bool {
		return $year >= 10 && $year <= 90
			&& $unspecifiedDigit->getYear() === 1
			&& $unspecifiedDigit->yearHasOnlyLastDigitsUnspecified();
	}

	private static function isMonthOfYear1To31( ExtDate|Season $date, int $year ): bool {
		return $year >= 1 && $year <= 31
			&& $date instanceof ExtDate
			&& $date->precision() === ExtDate::PRECISION_MONTH;
	}

	/**
	 * @return array{int, int} The earliest and the latest year the humanization names: a year with unspecified last
	 *     digits names the span they allow, and any other year names itself with its unspecified digits read as 0
	 */
	public static function yearsRead( int $year, UnspecifiedDigit $unspecifiedDigit ): array {
		if ( !$unspecifiedDigit->yearHasOnlyLastDigitsUnspecified() ) {
			return [ $year, $year ];
		}

		$yearWithNines = $unspecifiedDigit->yearWithUnspecifiedDigitsAsNine() ?? $year;

		return [ min( $year, $yearWithNines ), max( $year, $yearWithNines ) ];
	}

}
