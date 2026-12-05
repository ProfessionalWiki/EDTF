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
use EDTF\PackagePrivate\Humanizer\Internationalization\Capitalizer;
use EDTF\PackagePrivate\Humanizer\Internationalization\MessageBuilder;
use EDTF\PackagePrivate\Humanizer\Strategy\LanguageStrategy;
use Override;

final class InternationalizedHumanizer implements Humanizer {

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

	private const YEAR_IN_PERIOD_MESSAGES = [
		1 => 'edtf-year-in-decade',
		2 => 'edtf-year-in-century',
		3 => 'edtf-year-in-millennium',
	];

	public function __construct(
		private readonly MessageBuilder $messageBuilder,
		private readonly LanguageStrategy $languageStrategy,
		private readonly Capitalizer $capitalizer
	) {
	}

	#[Override]
	public function humanize( EdtfValue $edtf ): string {
		return $this->capitalizer->capitalizeFirstCharacter(
			$this->humanizeAsWhole( $edtf, CommonEraLabel::isNeededFor( $edtf ) )
		);
	}

	private function humanizeAsWhole( EdtfValue $edtf, bool $withCommonEra ): string {
		if ( $edtf instanceof ExtDate && $this->isUnqualifiedYearInPeriod( $edtf ) ) {
			return $this->humanizeYearInPeriod( $edtf, $withCommonEra );
		}

		if ( $edtf instanceof Interval && $edtf->getEstimated() !== null ) {
			return $this->humanizeYearWithSignificantDigits( $edtf, $withCommonEra );
		}

		return $this->humanizeWithinPhrase( $edtf, $withCommonEra );
	}

	private function isUnqualifiedYearInPeriod( ExtDate $date ): bool {
		return $date->precision() === ExtDate::PRECISION_YEAR
			&& $date->getQualification()->isFullyKnown()
			&& ( $date->getYear() ?? 0 ) > 0
			&& $date->getUnspecifiedDigit()->yearHasOnlyLastDigitsUnspecified()
			&& array_key_exists( $date->getUnspecifiedDigit()->getYear(), self::YEAR_IN_PERIOD_MESSAGES );
	}

	private function humanizeYearInPeriod( ExtDate $date, bool $withCommonEra ): string {
		if ( $withCommonEra ) {
			// Of the years in a period, only a decade of years 10 to 99 takes its era
			return $this->message( 'edtf-year-in-decade-ce', (string)$date->getYear() );
		}

		return $this->message(
			self::YEAR_IN_PERIOD_MESSAGES[$date->getUnspecifiedDigit()->getYear()],
			(string)$date->getYear()
		);
	}

	private function humanizeYearWithSignificantDigits( Interval $interval, bool $withCommonEra ): string {
		return $this->message(
			'edtf-year-with-significant-digits',
			$this->humanizeSingleYear( $interval->getStartDate()->getYear() ?? 0, MessageForm::Base, $withCommonEra ),
			$this->humanizeSingleYear( $interval->getEndDate()->getYear() ?? 0, MessageForm::Base, $withCommonEra ),
			$this->humanizeSingleYear( $interval->getEstimated() ?? 0, MessageForm::Base, $withCommonEra )
		);
	}

	/**
	 * Humanizes a value as part of a longer text, such as an interval or a set, where a year with unspecified last
	 * digits keeps its short form
	 *
	 * @param bool $withCommonEra Whether its years from year 1 on take their era, as decided for the whole humanization
	 */
	public function humanizeWithinPhrase( EdtfValue $edtf, bool $withCommonEra ): string {
		if ( $edtf instanceof ExtDate ) {
			return $this->humanizeDate( $edtf, $withCommonEra );
		}

		if ( $edtf instanceof ExtDateTime ) {
			return $this->humanizeDateTime( $edtf, $withCommonEra );
		}

		if ( $edtf instanceof Season ) {
			return $this->humanizeSeason( $edtf, $withCommonEra );
		}

		if ( $edtf instanceof Interval ) {
			return $this->humanizeInterval( $edtf, $withCommonEra );
		}

		return '';
	}

	private function humanizeSeason( Season $season, bool $withCommonEra ): string {
		$seasonName = $this->message( self::SEASON_MAP[$season->getSeason()] );
		$unspecifiedDigit = $season->getUnspecifiedDigit();

		if ( $unspecifiedDigit->fullyUnspecifiedYear() ) {
			return $this->message( 'edtf-season-of-unknown-year', $seasonName );
		}

		return $this->message(
			'edtf-season-and-year',
			$seasonName,
			$this->humanizeYear( $season->getYear(), $unspecifiedDigit, MessageForm::InDate, $withCommonEra )
		);
	}

	private function humanizeDate( ExtDate $date, bool $withCommonEra ): string {
		$humanizedDate = $this->humanizeDateWithoutUncertainty( $date, $withCommonEra );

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
	 * @param list<string> $parts
	 */
	private function humanSeparator( array $parts ) : string {
		if ( count( $parts ) < 2 ) {
			return $parts[0] ?? '';
		}

		$parts[] = $this->message( 'edtf-and-prefix',  array_pop( $parts ) );

		return implode( ', ', $parts );
	}

	private function message( string $key, string ...$parameters ): string {
		return $this->messageBuilder->buildMessage( $key, ...$parameters );
	}

	/**
	 * A language that lacks the form of a message, such as edtf-april-in-date, takes the message without it
	 */
	private function messageInForm( string $key, MessageForm $form, string ...$parameters ): string {
		$keyInForm = $key . $form->value;

		return $this->message( $this->messageBuilder->has( $keyInForm ) ? $keyInForm : $key, ...$parameters );
	}

	private function humanizeDateWithoutUncertainty( ExtDate $date, bool $withCommonEra ): string {
		$year = $this->humanizeYearOfDate( $date, $withCommonEra );
		$months = $this->namedMonths( $date );

		if ( count( $months ) > 1 ) {
			return $this->humanizeDateInOneOfMonths( $date, $year, $months );
		}

		$days = $this->humanizeDays( $date, null );
		$month = $months === [] ? null : $this->monthName( $months[0] );

		if ( $this->hasOnlyFirstDigitUnspecified( $date->getUnspecifiedDigit()->dayDigits() ) ) {
			return $this->humanizeDateOnOneOfDays( $year, $month, $days[0] );
		}

		return $this->humanizeYearMonthDay( $year, $month, $days );
	}

	/**
	 * @return int[] The months the humanization names: none for a missing or fully unspecified month
	 */
	private function namedMonths( ExtDate $date ): array {
		if ( $date->getUnspecifiedDigit()->getMonth() === 1 ) {
			return $date->getPossibleMonths();
		}

		$month = $date->getMonth();

		return $month === null ? [] : [ $month ];
	}

	/**
	 * @param int[] $months Earliest first
	 */
	private function humanizeDateInOneOfMonths( ExtDate $date, ?string $year, array $months ): string {
		$groups = $this->monthsGroupedByDays( $date, $months );

		if ( count( $groups ) === 1 ) {
			return $this->humanizeDateInMonthRange(
				$year,
				$this->humanizeMonths( $months ),
				$this->humanizeDays( $date, null )
			);
		}

		$parameters = [
			$this->humanizeDaysOfMonth( $date, $groups[0][0] ),
			$this->humanizeMonths( $groups[0] ),
			$this->humanizeDaysOfMonth( $date, $groups[1][0] ),
			$this->humanizeMonths( $groups[1] ),
		];

		if ( $year === null ) {
			return $this->message( 'edtf-day-of-two-month-groups', ...$parameters );
		}

		$parameters[] = $year;

		return $this->message( 'edtf-day-of-two-month-groups-and-year', ...$parameters );
	}

	/**
	 * @param int[] $months Earliest first
	 *
	 * @return int[][] The months that have the same days, by their earliest month: at most two groups, as months
	 * differ only after the 28th and no day with one unspecified digit can be the 31st, the 29th or 30th, and a day
	 * of February
	 */
	private function monthsGroupedByDays( ExtDate $date, array $months ): array {
		if ( $date->getUnspecifiedDigit()->getDay() !== 1 ) {
			return [ $months ];
		}

		$groups = [];

		foreach ( $months as $month ) {
			$groups[implode( ',', $date->getPossibleDaysOfMonth( $month ) )][] = $month;
		}

		return array_values( $groups );
	}

	private function humanizeDaysOfMonth( ExtDate $date, int $month ): string {
		return $this->humanizeDayText( $this->humanizeDays( $date, $month ) ) ?? '';
	}

	/**
	 * @param int[] $months Earliest first
	 */
	private function humanizeMonths( array $months ): string {
		$first = $months[0];
		$last = $months[count( $months ) - 1];

		if ( $first === $last ) {
			return $this->monthName( $first );
		}

		if ( $last - $first === count( $months ) - 1 ) {
			return $this->message( 'edtf-month-range', $this->monthName( $first ), $this->monthName( $last ) );
		}

		return $this->humanizeOneOf(
			'edtf-one-of-months',
			array_map( $this->monthName( ... ), $months )
		);
	}

	/**
	 * @param string[] $names
	 */
	private function humanizeOneOf( string $messageKey, array $names ): string {
		$lastName = array_pop( $names ) ?? '';

		return $this->message( $messageKey, implode( ', ', $names ), $lastName );
	}

	private function hasOnlyFirstDigitUnspecified( ?string $digits ): bool {
		return preg_match( '/^X\d$/', (string)$digits ) === 1;
	}

	private function humanizeDateOnOneOfDays( ?string $year, ?string $month, string $days ): string {
		if ( $month !== null ) {
			return $this->humanizeDateInMonthRange( $year, $month, [ $days ] );
		}

		if ( $year !== null ) {
			return $this->message( 'edtf-one-of-days-and-year', $days, $year );
		}

		return $days;
	}

	/**
	 * @return string|null Null for a date with a month or day whose year is unknown
	 */
	private function humanizeYearOfDate( ExtDate $date, bool $withCommonEra ): ?string {
		$year = $date->getYear();
		$unspecifiedDigit = $date->getUnspecifiedDigit();

		if ( $date->precision() === ExtDate::PRECISION_YEAR ) {
			return $this->humanizeYear( $year ?? 0, $unspecifiedDigit, MessageForm::Base, $withCommonEra );
		}

		if ( $year === null || $unspecifiedDigit->fullyUnspecifiedYear() ) {
			return null;
		}

		return $this->humanizeYear( $year, $unspecifiedDigit, MessageForm::InDate, $withCommonEra );
	}

	private function humanizeYear(
		int $year,
		UnspecifiedDigit $unspecifiedDigit,
		MessageForm $form,
		bool $withCommonEra
	): string {
		if ( $unspecifiedDigit->fullyUnspecifiedYear() ) {
			return $this->message( 'edtf-unknown-year' );
		}

		$span = $this->yearSpanReachingBeforeCommonEra( $year, $unspecifiedDigit );

		if ( $span !== null ) {
			return $this->message(
				'edtf-year-range',
				$this->humanizeSingleYear( $span[0], $form, $withCommonEra ),
				$this->humanizeSingleYear( $span[1], $form, $withCommonEra )
			);
		}

		if ( $unspecifiedDigit->yearHasOnlyLastDigitsUnspecified() ) {
			return $this->messageInForm(
				$withCommonEra ? 'edtf-year-with-unspecified-last-digits-ce' : 'edtf-year-with-unspecified-last-digits',
				$form,
				(string)$year
			);
		}

		return $this->humanizeSingleYear( $year, $form, $withCommonEra );
	}

	private function humanizeSingleYear( int $year, MessageForm $form, bool $withCommonEra ): string {
		if ( $year <= 0 ) {
			return $this->messageInForm( 'edtf-bc-year', $form, $this->numberBeforeCommonEra( $year ) );
		}

		return $this->messageInForm( $withCommonEra ? 'edtf-year-ce' : 'edtf-date-year', $form, (string)$year );
	}

	/**
	 * @return int[]|null The earliest and the latest year that a year with unspecified last digits can be, when the
	 *     earliest is before year 1, where the last digits no longer name the span
	 */
	private function yearSpanReachingBeforeCommonEra( int $year, UnspecifiedDigit $unspecifiedDigit ): ?array {
		if ( $year > 0 || !$unspecifiedDigit->yearHasOnlyLastDigitsUnspecified() ) {
			return null;
		}

		return CommonEraLabel::yearsRead( $year, $unspecifiedDigit );
	}

	/**
	 * EDTF numbers years as ISO 8601 does, so year 0 is 1 BCE and year -1 is 2 BCE. For the earliest year,
	 * -PHP_INT_MAX, 1 - year would be beyond PHP_INT_MAX.
	 */
	private function numberBeforeCommonEra( int $year ): string {
		return ltrim( (string)( $year - 1 ), '-' );
	}

	private function monthName( int $month ): string {
		return $this->message( self::MONTH_MAP[$month] );
	}

	/**
	 * @param int|null $month The month whose days to name, or null for the days of every month the date can be in
	 *
	 * @return string[] No day, the day or the days it can be on, or the first and the last day it can be on
	 */
	private function humanizeDays( ExtDate $date, ?int $month ): array {
		$unspecifiedDigit = $date->getUnspecifiedDigit();

		if ( $unspecifiedDigit->dayHasOnlyLastDigitUnspecified() ) {
			return $this->humanizeDayRange( $this->possibleDays( $date, $month ) );
		}

		if ( $this->hasOnlyFirstDigitUnspecified( $unspecifiedDigit->dayDigits() ) ) {
			return [ $this->humanizeOneOfDays( $this->possibleDays( $date, $month ) ) ];
		}

		$day = $date->getDay();

		return $day === null ? [] : [ $this->languageStrategy->applyOrdinalEnding( $day ) ];
	}

	/**
	 * @return int[] Earliest first
	 */
	private function possibleDays( ExtDate $date, ?int $month ): array {
		return $month === null ? $date->getPossibleDays() : $date->getPossibleDaysOfMonth( $month );
	}

	/**
	 * @param int[] $days Earliest first
	 *
	 * @return string[]
	 */
	private function humanizeDayRange( array $days ): array {
		$firstDay = $days[0];
		$lastDay = $days[count( $days ) - 1];

		if ( $firstDay === $lastDay ) {
			return [ $this->languageStrategy->applyOrdinalEnding( $firstDay ) ];
		}

		return [
			$this->languageStrategy->applyOrdinalEnding( $firstDay ),
			$this->languageStrategy->applyOrdinalEnding( $lastDay )
		];
	}

	/**
	 * @param int[] $days
	 */
	private function humanizeOneOfDays( array $days ): string {
		return $this->humanizeOneOf(
			'edtf-one-of-days',
			array_map( $this->languageStrategy->applyOrdinalEnding( ... ), $days )
		);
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
			array_filter( [ $month, $this->humanizeDayText( $days ), $year ], is_string( ... ) )
		);
	}

	private function humanizeInterval( Interval $interval, bool $withCommonEra ): string {
		if ( $interval->isNormalInterval() ) {
			return $this->message(
				'edtf-interval-normal',
				$this->humanizeWithinPhrase( $interval->getStartDate(), $withCommonEra ),
				$this->humanizeWithinPhrase( $interval->getEndDate(), $withCommonEra )
			);
		}

		if ( $interval->hasOpenEnd() ) {
			return $this->message(
				'edtf-interval-open-end',
				$this->humanizeWithinPhrase( $interval->getStartDate(), $withCommonEra )
			);
		}

		if ( $interval->hasOpenStart() ) {
			return $this->message(
				'edtf-interval-open-start',
				$this->humanizeWithinPhrase( $interval->getEndDate(), $withCommonEra )
			);
		}

		if ( $interval->hasUnknownEnd() ) {
			return $this->message(
				'edtf-interval-unknown-end',
				$this->humanizeWithinPhrase( $interval->getStartDate(), $withCommonEra )
			);
		}

		return $this->message(
			'edtf-interval-unknown-start',
			$this->humanizeWithinPhrase( $interval->getEndDate(), $withCommonEra )
		);
	}

	private function humanizeDateTime( ExtDateTime $dateTime, bool $withCommonEra ): string {
		return sprintf( "%02d:%02d:%02d", $dateTime->getHour(), $dateTime->getMinute(), $dateTime->getSecond() )
			. ' ' . $this->humanizeTimeZoneOffset( $dateTime->getTimezoneOffset() )
			. ' ' . $this->humanizeDate( $dateTime->getDate(), $withCommonEra );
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
