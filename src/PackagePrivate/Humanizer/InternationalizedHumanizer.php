<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Humanizer;

use EDTF\EdtfValue;
use EDTF\Humanizer;
use EDTF\Model\ExtDate;
use EDTF\Model\ExtDateTime;
use EDTF\Model\Interval;
use EDTF\Model\Qualification;
use EDTF\Model\Season;
use EDTF\Model\UnspecifiedDigit;
use EDTF\PackagePrivate\Humanizer\Internationalization\MessageBuilder;
use EDTF\PackagePrivate\Humanizer\Strategy\LanguageStrategy;

class InternationalizedHumanizer implements Humanizer {

	private const SEASON_MAP = [
		21 => 'edtf-spring',
		22 => 'edtf-summer',
		23 => 'edtf-autumn',
		24 => 'edtf-winter',
		25 => 'edtf-spring-north',
		26 => 'edtf-summer-north',
		27 => 'edtf-autumn-north',
		28 => 'edtf-winter-north',
		29 => 'edtf-spring-south',
		30 => 'edtf-summer-south',
		31 => 'edtf-autumn-south',
		32 => 'edtf-winter-south',
		33 => 'edtf-quarter-1',
		34 => 'edtf-quarter-2',
		35 => 'edtf-quarter-3',
		36 => 'edtf-quarter-4',
		37 => 'edtf-quadrimester-1',
		38 => 'edtf-quadrimester-2',
		39 => 'edtf-quadrimester-3',
		40 => 'edtf-semester-1',
		41 => 'edtf-semester-2',
	];

	private const MONTH_MAP = [
		1 => 'edtf-january',
		2 => 'edtf-february',
		3 => 'edtf-march',
		4 => 'edtf-april',
		5 => 'edtf-may',
		6 => 'edtf-june',
		7 => 'edtf-july',
		8 => 'edtf-august',
		9 => 'edtf-september',
		10 => 'edtf-october',
		11 => 'edtf-november',
		12 => 'edtf-december',
	];

	private const LONGEST_MONTH_LENGTHS = [ 1 => 31, 2 => 29, 3 => 31, 4 => 30, 5 => 31, 6 => 30, 7 => 31, 8 => 31, 9 => 30, 10 => 31, 11 => 30, 12 => 31 ];

	private MessageBuilder $messageBuilder;
	private LanguageStrategy $languageStrategy;

	public function __construct( MessageBuilder $messageBuilder, LanguageStrategy $languageStrategy ) {
		$this->messageBuilder = $messageBuilder;
		$this->languageStrategy = $languageStrategy;
	}

	public function humanize( EdtfValue $edtf ): string {
		if ( $edtf instanceof ExtDate ) {
			return $this->humanizeDate( $edtf );
		}

		if ( $edtf instanceof ExtDateTime ) {
			return $this->humanizeDateTime( $edtf );
		}

		if ( $edtf instanceof Season ) {
			return $this->humanizeSeason( $edtf );
		}

		if ( $edtf instanceof Interval ) {
			return $this->humanizeInterval( $edtf );
		}

		return '';
	}

	private function humanizeSeason( Season $season ): string {
		$seasonName = $this->message( self::SEASON_MAP[$season->getSeason()] );
		$unspecifiedDigit = $season->getUnspecifiedDigit();

		if ( $unspecifiedDigit->fullyUnspecifiedYear() ) {
			return $this->message( 'edtf-season-of-unknown-year', $seasonName );
		}

		return $this->message(
			'edtf-season-and-year',
			$seasonName,
			$season->getYear() . $this->yearEnding( $unspecifiedDigit )
		);
	}

	private function humanizeDate( ExtDate $date ): string {
		$humanizedDate = $this->humanizeDateWithoutUncertainty( $date );

		if ( !$date->getQualification()->isFullyKnown() ) {
			return $this->humanizeQualifiedDate( $date, $humanizedDate );
		}

		return $humanizedDate;
	}

	private function humanizeQualifiedDate( ExtDate $date, string $humanizedDate ): string {
		if ( $date->isUniformlyQualified() ) {
			return $this->message(
				$this->getUniformQualificationMessageKey( $date->getQualification() ),
				$humanizedDate
			);
		}

		return $this->message(
			'edtf-qualified-date',
			$humanizedDate,
			$this->buildQualificationMessage( $date->getQualification() )
		);
	}

	private function getUniformQualificationMessageKey( Qualification $qualification ): string {
		if ( $qualification->isApproximate() && $qualification->isUncertain() ) {
			return 'edtf-maybe-circa';
		}

		if ( $qualification->isUncertain() ) {
			return 'edtf-maybe';
		}

		return 'edtf-circa';
	}

	private function buildQualificationMessage( Qualification $qualification ): string {
		$qualificationMessages = [];

		if ( !$qualification->yearIsKnown() ) {
			$qualificationMessages[] = $this->message(
				$this->getYearQualificationMessageKey( $qualification ),
				$this->message( 'edtf-year' )
			);
		}

		if ( !$qualification->monthIsKnown() ) {
			$qualificationMessages[] = $this->message(
				$this->getMonthQualificationMessageKey( $qualification ),
				$this->message( 'edtf-month' )
			);
		}

		if ( !$qualification->dayIsKnown() ) {
			$qualificationMessages[] = $this->message(
				$this->getDayQualificationMessageKey( $qualification ),
				$this->message( 'edtf-day' )
			);
		}

		return $this->humanSeparator( $qualificationMessages );
	}

	private function getYearQualificationMessageKey( Qualification $qualification ): string {
		if ( $qualification->yearIsApproximate() && $qualification->yearIsUncertain() ) {
			return 'edtf-parts-uncertain-and-approximate';
		}

		if ( $qualification->yearIsApproximate() ) {
			return 'edtf-parts-approximate';
		}

		return 'edtf-parts-uncertain';
	}

	private function getMonthQualificationMessageKey( Qualification $qualification ): string {
		if ( $qualification->monthIsApproximate() && $qualification->monthIsUncertain() ) {
			return 'edtf-parts-uncertain-and-approximate';
		}

		if ( $qualification->monthIsApproximate() ) {
			return 'edtf-parts-approximate';
		}

		return 'edtf-parts-uncertain';
	}

	private function getDayQualificationMessageKey( Qualification $qualification ): string {
		if ( $qualification->dayIsApproximate() && $qualification->dayIsUncertain() ) {
			return 'edtf-parts-uncertain-and-approximate';
		}

		if ( $qualification->dayIsApproximate() ) {
			return 'edtf-parts-approximate';
		}

		return 'edtf-parts-uncertain';
	}

	/**
	 * @param string[] $parts
	 */
	private function humanSeparator( array $parts ) : string {
		if ( count( $parts ) === 1 ) {
			return current( $parts );
		}

		$parts[] = $this->message( 'edtf-and-prefix',  array_pop( $parts ) );

		return implode( ', ', $parts );
	}

	private function message( string $key, string ...$parameters ): string {
		return $this->messageBuilder->buildMessage( $key, ...$parameters );
	}

	private function humanizeDateWithoutUncertainty( ExtDate $date ): string {
		$year = $this->humanizeYearOfDate( $date );

		if ( $date->getUnspecifiedDigit()->monthHasOnlyLastDigitUnspecified() ) {
			return $this->humanizeDateInMonthRange( $year, $this->humanizeMonthRange( $date ), $this->humanizeDays( $date ) );
		}

		$month = $date->getMonth();

		return $this->humanizeYearMonthDay(
			$year,
			$month === null ? null : $this->monthName( $month ),
			$this->humanizeDays( $date )
		);
	}

	private function humanizeYearOfDate( ExtDate $date ): ?string {
		$year = $date->getYear();
		$unspecifiedDigit = $date->getUnspecifiedDigit();

		if ( $year === null || ( $unspecifiedDigit->fullyUnspecifiedYear() && $date->precision() !== ExtDate::PRECISION_YEAR ) ) {
			return null;
		}

		return $this->humanizeYear( $year, $unspecifiedDigit );
	}

	private function humanizeYear( int $year, UnspecifiedDigit $unspecifiedDigit ): string {
		if ( $unspecifiedDigit->fullyUnspecifiedYear() ) {
			return $this->message( 'edtf-unknown-year' );
		}

		$yearStr = (string)abs( $year );

		if ( $year <= -1000 ) {
			return $this->message( 'edtf-bc-year', $yearStr );
		}

		if ( $year < 0 ) {
			return $this->message( 'edtf-bc-year-short', $yearStr );
		}

		$endingChar = $this->yearEnding( $unspecifiedDigit );

		if ( $year < 1000 ) {
			return $this->message( 'edtf-year-short', $yearStr . $endingChar );
		}

		return $yearStr . $endingChar;
	}

	/**
	 * The 's' to add to a year whose decade or century is unspecified, as in 197X or 19XX
	 */
	private function yearEnding( UnspecifiedDigit $unspecifiedDigit ): string {
		return $unspecifiedDigit->century() || $unspecifiedDigit->decade() ? 's' : '';
	}

	private function humanizeMonthRange( ExtDate $date ): string {
		$firstOfTen = $date->getMonth() ?? 0;

		return $this->message(
			'edtf-month-range',
			$this->monthName( max( 1, $firstOfTen ) ),
			$this->monthName( min( 12, $firstOfTen + 9 ) )
		);
	}

	private function monthName( int $month ): string {
		return $this->message( self::MONTH_MAP[$month] );
	}

	/**
	 * @return string[] No day, the day, or the first and the last day the date can be on
	 */
	private function humanizeDays( ExtDate $date ): array {
		$day = $date->getDay();

		if ( !$date->getUnspecifiedDigit()->dayHasOnlyLastDigitUnspecified() ) {
			return $day === null ? [] : [ $this->languageStrategy->applyOrdinalEnding( $day ) ];
		}

		$firstOfTen = $day ?? 0;
		$firstDay = max( 1, $firstOfTen );
		$lastDay = min( $firstOfTen + 9, $this->longestPossibleMonthLength( $date ) );

		if ( $firstDay === $lastDay ) {
			return [ $this->languageStrategy->applyOrdinalEnding( $firstDay ) ];
		}

		return [
			$this->languageStrategy->applyOrdinalEnding( $firstDay ),
			$this->languageStrategy->applyOrdinalEnding( $lastDay )
		];
	}

	private function longestPossibleMonthLength( ExtDate $date ): int {
		$month = $date->getMonth();

		if ( $month === null ) {
			return 31;
		}

		if ( $month === 2 && !$this->canBeLeapYear( $date ) ) {
			return 28;
		}

		return self::LONGEST_MONTH_LENGTHS[$month];
	}

	private function canBeLeapYear( ExtDate $date ): bool {
		$year = $date->getYear();

		return $year === null
			|| $date->getUnspecifiedDigit()->unspecified( 'year' )
			|| ( $year % 4 === 0 && ( $year % 100 !== 0 || $year % 400 === 0 ) );
	}

	/**
	 * @param string[] $days
	 */
	private function humanizeDayText( array $days ): ?string {
		if ( count( $days ) === 2 ) {
			return $this->message( 'edtf-day-range', ...$days );
		}

		return $days[0] ?? null;
	}

	/**
	 * @param string[] $days
	 */
	private function humanizeDateInMonthRange( ?string $year, string $months, array $days ): string {
		$day = $this->humanizeDayText( $days );

		if ( $day === null ) {
			return $this->humanizeYearMonthDay( $year, $months, [] );
		}

		if ( $year === null ) {
			return $this->message( 'edtf-day-of-months', $day, $months );
		}

		return $this->message( 'edtf-day-of-months-and-year', $day, $months, $year );
	}

	/**
	 * @param string[] $days
	 */
	private function humanizeYearMonthDay( ?string $year, ?string $month, array $days ): string {
		if ( $year !== null && $month !== null && $days !== [] ) {
			return count( $days ) === 2
				? $this->message( 'edtf-full-date-with-day-range', $year, $month, ...$days )
				: $this->message( 'edtf-full-date', $year, $month, $days[0] );
		}

		if ( $year !== null && $month === null && $days !== [] ) {
			return count( $days ) === 2
				? $this->message( 'edtf-day-range-and-year', $days[0], $days[1], $year )
				: $this->message( 'edtf-day-and-year', $days[0], $year );
		}

		return implode(
			' ',
			array_filter( [ $month, $this->humanizeDayText( $days ), $year ], 'is_string' )
		);
	}

	private function humanizeInterval( Interval $interval ): string {
		if ( $interval->isNormalInterval() ) {
			$humanizedStartDate = $this->humanize( $interval->getStartDate() );
			$humanizedEndDate = $this->humanize( $interval->getEndDate() );

			return $this->message(
				'edtf-interval-normal',
				!$this->languageStrategy->monthUppercaseFirst() ? strtolower(
					$humanizedStartDate
				) : $humanizedStartDate,
				!$this->languageStrategy->monthUppercaseFirst() ? strtolower( $humanizedEndDate ) : $humanizedEndDate
			);
		}

		if ( $interval->hasOpenEnd() ) {
			return $this->message(
				'edtf-interval-open-end',
				$this->humanize( $interval->getStartDate() )
			);
		}

		if ( $interval->hasOpenStart() ) {
			return $this->message(
				'edtf-interval-open-start',
				$this->humanize( $interval->getEndDate() )
			);
		}

		if ( $interval->hasUnknownEnd() ) {
			return $this->message(
				'edtf-interval-unknown-end',
				$this->humanize( $interval->getStartDate() )
			);
		}

		if ( $interval->hasUnknownStart() ) {
			return $this->message(
				'edtf-interval-unknown-start',
				$this->humanize( $interval->getEndDate() )
			);
		}

		return '';
	}

	private function humanizeDateTime( ExtDateTime $dateTime ): string {
		return sprintf( "%02d:%02d:%02d", $dateTime->getHour(), $dateTime->getMinute(), $dateTime->getSecond() )
			. ' ' . $this->humanizeTimeZoneOffset( $dateTime->getTimezoneOffset() )
			. ' ' . $this->humanizeDate( $dateTime->getDate() );
	}

	private function humanizeTimeZoneOffset( ?int $offsetInMinutes ): string {
		if ( $offsetInMinutes === null ) {
			return '(' . $this->message( 'edtf-local-time' ) . ')';
		}

		if ( $offsetInMinutes === 0 ) {
			return 'UTC';
		}

		return 'UTC'
			. ( $offsetInMinutes < 0 ? '-' : '+' )
			. (string)floor( abs( $offsetInMinutes ) / 60 )
			. ( $offsetInMinutes % 60 === 0 ? '' : sprintf( ":%02d", abs( $offsetInMinutes ) % 60 ) );
	}

}
