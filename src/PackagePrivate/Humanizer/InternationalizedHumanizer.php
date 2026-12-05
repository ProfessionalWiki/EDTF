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
		25 => 'edtf-spring',
		26 => 'edtf-summer',
		27 => 'edtf-autumn',
		28 => 'edtf-winter',
		29 => 'edtf-spring',
		30 => 'edtf-summer',
		31 => 'edtf-autumn',
		32 => 'edtf-winter',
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

	private const HEMISPHERE_MESSAGES = [
		25 => 'edtf-northern-hemisphere',
		26 => 'edtf-northern-hemisphere',
		27 => 'edtf-northern-hemisphere',
		28 => 'edtf-northern-hemisphere',
		29 => 'edtf-southern-hemisphere',
		30 => 'edtf-southern-hemisphere',
		31 => 'edtf-southern-hemisphere',
		32 => 'edtf-southern-hemisphere',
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
		$humanizedSeason = $this->humanizeSeasonOfYear( $season, $withCommonEra );
		$hemisphereMessageKey = self::HEMISPHERE_MESSAGES[$season->getSeason()] ?? null;

		if ( $hemisphereMessageKey === null ) {
			return $humanizedSeason;
		}

		return $this->message( $hemisphereMessageKey, $humanizedSeason );
	}

	private function humanizeSeasonOfYear( Season $season, bool $withCommonEra ): string {
		$seasonName = $this->message( self::SEASON_MAP[$season->getSeason()] );
		$unspecifiedDigit = $season->getUnspecifiedDigit();

		if ( $unspecifiedDigit->fullyUnspecifiedYear() ) {
			return $this->message( 'edtf-of-unknown-year', $seasonName );
		}

		return $this->message(
			'edtf-date-season',
			$seasonName,
			$this->humanizeYear( $season->getYear(), $unspecifiedDigit, MessageForm::InDate, $withCommonEra )
		);
	}

	private function humanizeDate( ExtDate $date, bool $withCommonEra ): string {
		$humanizedDate = $this->humanizeDateWithoutQualification( $date, $withCommonEra );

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

	private function humanizeDateWithoutQualification( ExtDate $date, bool $withCommonEra ): string {
		if ( $date->precision() === ExtDate::PRECISION_YEAR ) {
			return $this->humanizeYear(
				$date->getYear() ?? 0,
				$date->getUnspecifiedDigit(),
				MessageForm::Base,
				$withCommonEra
			);
		}

		$year = $this->humanizeYearOfDate( $date, $withCommonEra );

		if ( $date->precision() === ExtDate::PRECISION_MONTH ) {
			return $this->humanizeMonthDate( $date, $year );
		}

		return $this->humanizeDayDate( $date, $year );
	}

	/**
	 * @return string|null Null for an unknown year
	 */
	private function humanizeYearOfDate( ExtDate $date, bool $withCommonEra ): ?string {
		$year = $date->getYear();
		$unspecifiedDigit = $date->getUnspecifiedDigit();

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

	private function humanizeMonthDate( ExtDate $date, ?string $year ): string {
		$months = $this->humanizeMonths( $this->namedMonths( $date ), MessageForm::Base );

		if ( $year === null ) {
			return $this->message( 'edtf-of-unknown-year', $months );
		}

		return $this->message( 'edtf-date-month', $year, $months );
	}

	/**
	 * @return list<int> The months the humanization names, earliest first: none for a missing or fully unspecified
	 *     month
	 */
	private function namedMonths( ExtDate $date ): array {
		if ( $date->getUnspecifiedDigit()->getMonth() === 1 ) {
			return array_values( $date->getPossibleMonths() );
		}

		$month = $date->getMonth();

		return $month === null ? [] : [ $month ];
	}

	/**
	 * @param list<int> $months Earliest first
	 */
	private function humanizeMonths( array $months, MessageForm $form ): string {
		return $this->humanizeRangeOrAlternatives(
			$months,
			'edtf-month-range',
			fn ( int $month ): string => $this->messageInForm( self::MONTH_MAP[$month], $form )
		);
	}

	/**
	 * @param list<int> $numbers The months or days a date can be in, earliest first
	 * @param callable(int): string $name
	 */
	private function humanizeRangeOrAlternatives( array $numbers, string $rangeMessageKey, callable $name ): string {
		$lastIndex = count( $numbers ) - 1;

		if ( $lastIndex === 0 ) {
			return $name( $numbers[0] );
		}

		if ( $lastIndex > 0 && $numbers[$lastIndex] - $numbers[0] === $lastIndex ) {
			return $this->message( $rangeMessageKey, $name( $numbers[0] ), $name( $numbers[$lastIndex] ) );
		}

		return $this->humanizeAlternatives( array_map( $name, $numbers ) );
	}

	/**
	 * @param list<string> $alternatives
	 */
	private function humanizeAlternatives( array $alternatives ): string {
		$last = array_pop( $alternatives ) ?? '';

		if ( $alternatives === [] ) {
			return $last;
		}

		return $this->message( 'edtf-list-or', $this->humanizeList( $alternatives ), $last );
	}

	/**
	 * @param non-empty-list<string> $items
	 */
	private function humanizeList( array $items ): string {
		return array_reduce(
			array_slice( $items, 1 ),
			fn ( string $list, string $item ): string => $this->message( 'edtf-list', $list, $item ),
			$items[0]
		);
	}

	private function humanizeDayDate( ExtDate $date, ?string $year ): string {
		$months = $this->namedMonths( $date );

		if ( $months === [] ) {
			return $this->humanizeDayOfUnknownMonth( $date, $year );
		}

		$monthGroups = $this->monthsGroupedByDays( $date, $months );

		if ( count( $monthGroups ) > 1 ) {
			return $this->humanizeDayInTwoMonthGroups( $year, $monthGroups[0], $monthGroups[1] );
		}

		$days = $monthGroups[0]['days'];
		$monthsAndDays = [ $this->humanizeMonths( $months, MessageForm::InDate ), $this->humanizeDays( $days ) ];

		if ( count( $months ) > 1 && count( $days ) === 1 ) {
			return $this->humanizeDateWithDay(
				'edtf-date-day-in-several-months',
				'edtf-date-day-in-several-months-no-year',
				$year,
				...$monthsAndDays
			);
		}

		return $this->humanizeDateWithDay( 'edtf-date-day', 'edtf-date-day-no-year', $year, ...$monthsAndDays );
	}

	private function humanizeDateWithDay(
		string $messageKey,
		string $messageKeyWithoutYear,
		?string $year,
		string ...$monthsAndDays
	): string {
		if ( $year === null ) {
			return $this->message( 'edtf-of-unknown-year', $this->message( $messageKeyWithoutYear, ...$monthsAndDays ) );
		}

		return $this->message( $messageKey, $year, ...$monthsAndDays );
	}

	private function humanizeDayOfUnknownMonth( ExtDate $date, ?string $year ): string {
		$days = $this->humanizeDays( $this->possibleDays( $date ) );

		if ( $year === null ) {
			return $this->message( 'edtf-date-day-of-unknown-month-and-year', $days );
		}

		return $this->message( 'edtf-date-day-of-unknown-month', $year, $days );
	}

	/**
	 * @param list<int> $months Earliest first
	 *
	 * @return list<array{months: list<int>, days: int[]}> The months that have the same days, with those days, by
	 *     their earliest month: at most two groups, as months differ only after the 28th and no day with one
	 *     unspecified digit can be the 31st, the 29th or 30th, and a day of February
	 */
	private function monthsGroupedByDays( ExtDate $date, array $months ): array {
		if ( $date->getUnspecifiedDigit()->getDay() !== 1 ) {
			return [ [ 'months' => $months, 'days' => $this->possibleDays( $date ) ] ];
		}

		$groups = [];

		foreach ( $months as $month ) {
			$days = $date->getPossibleDaysOfMonth( $month );
			$daysKey = implode( ',', $days );
			$groups[$daysKey]['months'][] = $month;
			$groups[$daysKey]['days'] = $days;
		}

		return array_values( $groups );
	}

	/**
	 * @param array{months: list<int>, days: int[]} $first
	 * @param array{months: list<int>, days: int[]} $other
	 */
	private function humanizeDayInTwoMonthGroups( ?string $year, array $first, array $other ): string {
		$monthsAndDays = [
			$this->humanizeMonths( $first['months'], MessageForm::InDate ),
			$this->humanizeDays( $first['days'] ),
			$this->humanizeMonths( $other['months'], MessageForm::InDate ),
			$this->humanizeDays( $other['days'] ),
		];

		return $this->humanizeDateWithDay(
			'edtf-date-day-in-two-month-groups',
			'edtf-date-day-in-two-month-groups-no-year',
			$year,
			...$monthsAndDays
		);
	}

	/**
	 * @return int[] The days the date can be on in any of its months, earliest first
	 */
	private function possibleDays( ExtDate $date ): array {
		$day = $date->getDay();

		// A specified day is the only one, which spares working out the days of the date's possible months
		if ( $day !== null && $date->getUnspecifiedDigit()->getDay() === 0 ) {
			return [ $day ];
		}

		return $date->getPossibleDays();
	}

	/**
	 * @param int[] $days Earliest first
	 */
	private function humanizeDays( array $days ): string {
		return $this->humanizeRangeOrAlternatives( array_values( $days ), 'edtf-day-range', $this->dayNumber( ... ) );
	}

	private function dayNumber( int $day ): string {
		return $this->languageStrategy->applyOrdinalEnding( $day );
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
