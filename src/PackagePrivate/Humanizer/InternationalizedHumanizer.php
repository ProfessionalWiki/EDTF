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
use EDTF\Model\Set;
use EDTF\Model\SetElement;
use EDTF\Model\SetElement\OpenSetElement;
use EDTF\Model\SetElement\RangeSetElement;
use EDTF\Model\SetElement\SingleDateSetElement;
use EDTF\Model\UnspecifiedDigit;
use EDTF\PackagePrivate\Humanizer\Internationalization\Capitalizer;
use EDTF\PackagePrivate\Humanizer\Internationalization\MessageBuilder;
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

	private const ALL_OF_RANGE_MESSAGES = [
		ExtDate::PRECISION_YEAR => 'edtf-set-all-years',
		ExtDate::PRECISION_MONTH => 'edtf-set-all-months',
		ExtDate::PRECISION_DAY => 'edtf-set-all-days',
	];

	private const ONE_OF_RANGE_MESSAGES = [
		ExtDate::PRECISION_YEAR => 'edtf-set-one-year',
		ExtDate::PRECISION_MONTH => 'edtf-set-one-month',
		ExtDate::PRECISION_DAY => 'edtf-set-one-day',
	];

	public function __construct(
		private readonly MessageBuilder $messageBuilder,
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
		if ( $edtf instanceof Set ) {
			return $this->humanizeSet( $edtf, $withCommonEra );
		}

		if ( $edtf instanceof ExtDate && $this->isUnqualifiedYearInPeriod( $edtf ) ) {
			return $this->humanizeYearInPeriod( $edtf, $withCommonEra );
		}

		if ( $edtf instanceof Interval && $edtf->getEstimated() !== null ) {
			return $this->humanizeYearWithSignificantDigits( $edtf, $withCommonEra );
		}

		return $this->humanizeWithinPhrase( $edtf, $withCommonEra );
	}

	private function humanizeSet( Set $set, bool $withCommonEra ): string {
		$elements = array_values( $set->getElements() );

		// Read as the date on its own, as 197X reads as some year in the 1970s, which the member of a longer set
		// shortens to the 1970s
		if ( count( $elements ) === 1 && $elements[0] instanceof SingleDateSetElement ) {
			return $this->humanizeAsWhole( $elements[0]->getDate(), $withCommonEra );
		}

		return $this->humanizeList(
			$this->humanizeSetMembers( $set, $withCommonEra ),
			$this->lastMemberMessageKey( $set )
		);
	}

	/**
	 * A member with an open start or end reads with its own "or" or "and", so a set that has one adds its last member
	 * with a variant that sets it apart, as in "1985 or an earlier year, or 1990"
	 */
	private function lastMemberMessageKey( Set $set ): string {
		$messageKey = $set->isAllMembers() ? 'edtf-list-and' : 'edtf-list-or';

		$hasOpenMember = array_filter(
			$set->getElements(),
			fn ( SetElement $element ): bool => $element instanceof OpenSetElement
		) !== [];

		return $hasOpenMember ? $this->keyOfVariantIfAny( $messageKey, '-with-open-member' ) : $messageKey;
	}

	/**
	 * @param bool $withCommonEra Whether its years from year 1 on take their era, as decided for the whole set
	 *
	 * @return list<string> Each member as part of a longer text, in the order of the set
	 */
	public function humanizeSetMembers( Set $set, bool $withCommonEra ): array {
		$isAllMembers = $set->isAllMembers();

		return array_map(
			fn ( SetElement $element ): string => $this->humanizeSetElement( $element, $isAllMembers, $withCommonEra ),
			array_values( $set->getElements() )
		);
	}

	private function humanizeSetElement( SetElement $setElement, bool $isAllMembers, bool $withCommonEra ): string {
		if ( $setElement instanceof SingleDateSetElement ) {
			return $this->humanizeWithinPhrase( $setElement->getDate(), $withCommonEra );
		}

		if ( $setElement instanceof RangeSetElement ) {
			return $this->humanizeRangeSetElement( $setElement, $isAllMembers, $withCommonEra );
		}

		if ( $setElement instanceof OpenSetElement ) {
			return $this->humanizeOpenSetElement( $setElement, $isAllMembers, $withCommonEra );
		}

		return '';
	}

	private function humanizeRangeSetElement(
		RangeSetElement $rangeSetElement,
		bool $isAllMembers,
		bool $withCommonEra
	): string {
		$precision = $rangeSetElement->getStart()->precision();

		return $this->humanizeRange(
			$isAllMembers ? self::ALL_OF_RANGE_MESSAGES[$precision] : self::ONE_OF_RANGE_MESSAGES[$precision],
			$rangeSetElement->getStart(),
			$rangeSetElement->getEnd(),
			$withCommonEra
		);
	}

	private function humanizeOpenSetElement(
		OpenSetElement $openSetElement,
		bool $isAllMembers,
		bool $withCommonEra
	): string {
		$humanizedDate = $this->humanizeWithinPhrase( $openSetElement->getDate(), $withCommonEra );
		$precisionSuffix = $openSetElement->getDate()->precisionAsString();

		if ( $openSetElement->isOpenEnd() ) {
			return $this->message(
				$isAllMembers ? 'edtf-' . $precisionSuffix . '-and-all-later' : 'edtf-' . $precisionSuffix . '-or-later',
				$humanizedDate
			);
		}

		return $this->message(
			$isAllMembers ? 'edtf-' . $precisionSuffix . '-and-all-earlier' : 'edtf-' . $precisionSuffix . '-or-earlier',
			$humanizedDate
		);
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
	 * Humanizes a value as part of a longer text, such as a set, where a year with unspecified last digits keeps its
	 * short form
	 *
	 * @param bool $withCommonEra Whether its years from year 1 on take their era, as decided for the whole humanization
	 */
	private function humanizeWithinPhrase( EdtfValue $edtf, bool $withCommonEra ): string {
		if ( $edtf instanceof ExtDate || $edtf instanceof Season ) {
			return $this->humanizeInPosition( $edtf, Position::Standalone, $withCommonEra );
		}

		if ( $edtf instanceof ExtDateTime ) {
			return $this->humanizeDateTime( $edtf, $withCommonEra );
		}

		if ( $edtf instanceof Interval ) {
			return $this->humanizeInterval( $edtf, $withCommonEra );
		}

		return '';
	}

	private function humanizeInPosition( ExtDate|Season $date, Position $position, bool $withCommonEra ): string {
		if ( $date instanceof Season ) {
			return $this->humanizeSeason( $date, $position, $withCommonEra );
		}

		return $this->humanizeDate( $date, $position, $withCommonEra );
	}

	/**
	 * A language that lacks the variant of a message for a position, such as edtf-date-day-end, wraps the standalone
	 * date in edtf-start or edtf-end, so that a missing variant never makes the humanization fall back to another
	 * language
	 *
	 * @param callable(Position): list<string> $parameters The parameters of the message, worded for the given position
	 */
	private function messageInPosition( string $messageKey, Position $position, callable $parameters ): string {
		$variantKey = $messageKey . $position->value;

		if ( $this->messageBuilder->has( $variantKey ) ) {
			return $this->message( $variantKey, ...$parameters( $position ) );
		}

		return $this->wrapForPosition( $position, $this->message( $messageKey, ...$parameters( Position::Standalone ) ) );
	}

	private function wrapForPosition( Position $position, string $humanizedDate ): string {
		return match ( $position ) {
			Position::Standalone => $humanizedDate,
			Position::Start => $this->message( 'edtf-start', $humanizedDate ),
			Position::End => $this->message( 'edtf-end', $humanizedDate ),
		};
	}

	/**
	 * The message of a hemisphere wraps the season in its position, so that a language's word for the position stays
	 * next to the season
	 */
	private function humanizeSeason( Season $season, Position $position, bool $withCommonEra ): string {
		$humanizedSeason = $this->humanizeSeasonOfYear( $season, $position, $withCommonEra );
		$hemisphereMessageKey = self::HEMISPHERE_MESSAGES[$season->getSeason()] ?? null;

		if ( $hemisphereMessageKey === null ) {
			return $humanizedSeason;
		}

		return $this->message( $hemisphereMessageKey, $humanizedSeason );
	}

	private function humanizeSeasonOfYear( Season $season, Position $position, bool $withCommonEra ): string {
		$seasonKey = self::SEASON_MAP[$season->getSeason()];
		$unspecifiedDigit = $season->getUnspecifiedDigit();

		if ( $unspecifiedDigit->fullyUnspecifiedYear() ) {
			return $this->wrapForPosition( $position, $this->message( 'edtf-of-unknown-year', $this->message( $seasonKey ) ) );
		}

		$year = $this->humanizeYearInDate( $season->getYear(), $unspecifiedDigit, $withCommonEra );

		return $this->messageInPosition(
			'edtf-date-season',
			$position,
			fn ( Position $at ): array => [ $this->messageInForm( $seasonKey, $at->nameForm() ), $year ]
		);
	}

	private function humanizeDate( ExtDate $date, Position $position, bool $withCommonEra ): string {
		if ( $date->getQualification()->isFullyKnown() ) {
			return $this->humanizeDateWithoutQualification( $date, $position, $withCommonEra );
		}

		return $this->humanizeQualifiedDate( $date, $position, $withCommonEra );
	}

	/**
	 * The variant of a qualifier for a position, such as edtf-circa-end, receives both the positioned and the
	 * standalone date, so that a language can put its word for the position before or after the qualifier
	 */
	private function humanizeQualifiedDate( ExtDate $date, Position $position, bool $withCommonEra ): string {
		$standaloneDate = $this->humanizeDateWithoutQualification( $date, Position::Standalone, $withCommonEra );
		[ $messageKey, $notes ] = $date->isUniformlyQualified()
			? [ $this->getUniformQualificationMessageKey( $date->getQualification() ), [] ]
			: [ 'edtf-qualified-date', [ $this->humanizeNotesOnParts( $date->getQualification() ) ] ];

		return $this->messageInPosition(
			$messageKey,
			$position,
			fn ( Position $at ): array => $at === Position::Standalone
				? [ $standaloneDate, ...$notes ]
				: [ $this->humanizeDateWithoutQualification( $date, $at, $withCommonEra ), ...$notes, $standaloneDate ]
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

	private function humanizeNotesOnParts( Qualification $qualification ): string {
		$notes = [];

		if ( !$qualification->yearIsKnown() ) {
			$notes[] = $this->noteOnPart( 'year', $qualification->yearIsUncertain(), $qualification->yearIsApproximate() );
		}

		if ( !$qualification->monthIsKnown() ) {
			$notes[] = $this->noteOnPart( 'month', $qualification->monthIsUncertain(), $qualification->monthIsApproximate() );
		}

		if ( !$qualification->dayIsKnown() ) {
			$notes[] = $this->noteOnPart( 'day', $qualification->dayIsUncertain(), $qualification->dayIsApproximate() );
		}

		return $this->humanizeList( $notes, 'edtf-note-and' );
	}

	/**
	 * A note is a whole clause, such as edtf-year-uncertain, so that its words can agree with the part
	 *
	 * @param 'year'|'month'|'day' $part
	 */
	private function noteOnPart( string $part, bool $isUncertain, bool $isApproximate ): string {
		if ( $isUncertain && $isApproximate ) {
			return $this->message( "edtf-$part-uncertain-approximate" );
		}

		return $this->message( $isApproximate ? "edtf-$part-approximate" : "edtf-$part-uncertain" );
	}

	private function message( string $key, string ...$parameters ): string {
		return $this->messageBuilder->buildMessage( $key, ...$parameters );
	}

	private function messageInForm( string $key, MessageForm $form, string ...$parameters ): string {
		return $this->message( $this->keyOfVariantIfAny( $key, $form->value ), ...$parameters );
	}

	/**
	 * A language that lacks a variant of a message, such as the form edtf-april-in-date or
	 * edtf-list-or-with-open-member, takes the message without it
	 */
	private function keyOfVariantIfAny( string $key, string $variantSuffix ): string {
		$variantKey = $key . $variantSuffix;

		return $this->messageBuilder->has( $variantKey ) ? $variantKey : $key;
	}

	private function humanizeDateWithoutQualification( ExtDate $date, Position $position, bool $withCommonEra ): string {
		if ( $date->precision() === ExtDate::PRECISION_YEAR ) {
			return $this->humanizeYearAsDate( $date, $position, $withCommonEra );
		}

		$year = $this->humanizeYearOfDate( $date, $withCommonEra );

		if ( $date->precision() === ExtDate::PRECISION_MONTH ) {
			return $this->humanizeMonthDate( $date, $year, $position );
		}

		return $this->humanizeDayDate( $date, $year, $position );
	}

	private function humanizeYearAsDate( ExtDate $date, Position $position, bool $withCommonEra ): string {
		$year = $date->getYear() ?? 0;
		$unspecifiedDigit = $date->getUnspecifiedDigit();
		$span = $this->yearSpanReachingBeforeCommonEra( $year, $unspecifiedDigit );

		if ( $span !== null ) {
			return $this->wrapForPosition( $position, $this->humanizeYearSpan( $span, MessageForm::Base, $withCommonEra ) );
		}

		[ $messageKey, $parameters ] = $this->yearMessage( $year, $unspecifiedDigit, $withCommonEra );

		return $this->messageInPosition( $messageKey, $position, fn (): array => $parameters );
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

		return $this->humanizeYearInDate( $year, $unspecifiedDigit, $withCommonEra );
	}

	/**
	 * The year of a date with a month, day or season
	 */
	private function humanizeYearInDate( int $year, UnspecifiedDigit $unspecifiedDigit, bool $withCommonEra ): string {
		$span = $this->yearSpanReachingBeforeCommonEra( $year, $unspecifiedDigit );

		if ( $span !== null ) {
			return $this->humanizeYearSpan( $span, MessageForm::InDate, $withCommonEra );
		}

		[ $messageKey, $parameters ] = $this->yearMessage( $year, $unspecifiedDigit, $withCommonEra );

		return $this->messageInForm( $messageKey, MessageForm::InDate, ...$parameters );
	}

	/**
	 * @param int[] $span The earliest and the latest year
	 */
	private function humanizeYearSpan( array $span, MessageForm $form, bool $withCommonEra ): string {
		return $this->message(
			'edtf-year-range',
			$this->humanizeSingleYear( $span[0], $form, $withCommonEra ),
			$this->humanizeSingleYear( $span[1], $form, $withCommonEra )
		);
	}

	/**
	 * @return array{string, list<string>} The message of the year's kind, such as edtf-bc-year, and its parameters
	 */
	private function yearMessage( int $year, UnspecifiedDigit $unspecifiedDigit, bool $withCommonEra ): array {
		if ( $unspecifiedDigit->fullyUnspecifiedYear() ) {
			return [ 'edtf-unknown-year', [] ];
		}

		if ( $unspecifiedDigit->yearHasOnlyLastDigitsUnspecified() ) {
			return [
				$withCommonEra ? 'edtf-year-with-unspecified-last-digits-ce' : 'edtf-year-with-unspecified-last-digits',
				[ (string)$year ]
			];
		}

		return $this->singleYearMessage( $year, $withCommonEra );
	}

	private function humanizeSingleYear( int $year, MessageForm $form, bool $withCommonEra ): string {
		[ $messageKey, $parameters ] = $this->singleYearMessage( $year, $withCommonEra );

		return $this->messageInForm( $messageKey, $form, ...$parameters );
	}

	/**
	 * @return array{string, list<string>}
	 */
	private function singleYearMessage( int $year, bool $withCommonEra ): array {
		if ( $year <= 0 ) {
			return [ 'edtf-bc-year', [ $this->numberBeforeCommonEra( $year ) ] ];
		}

		return [ $withCommonEra ? 'edtf-year-ce' : 'edtf-date-year', [ (string)$year ] ];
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

	private function humanizeMonthDate( ExtDate $date, ?string $year, Position $position ): string {
		$months = $this->namedMonths( $date );

		if ( $year === null ) {
			return $this->wrapForPosition(
				$position,
				$this->message( 'edtf-of-unknown-year', $this->humanizeMonths( $months, MessageForm::Base ) )
			);
		}

		return $this->messageInPosition(
			'edtf-date-month',
			$position,
			fn ( Position $at ): array => [ $year, $this->humanizeMonths( $months, $at->nameForm() ) ]
		);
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

		return $this->humanizeList( array_map( $name, $numbers ), 'edtf-list-or' );
	}

	/**
	 * @param list<string> $items
	 */
	private function humanizeList( array $items, string $lastItemMessageKey ): string {
		$list = array_shift( $items ) ?? '';
		$lastIndex = array_key_last( $items );

		foreach ( $items as $index => $item ) {
			$list = $this->message( $index === $lastIndex ? $lastItemMessageKey : 'edtf-list', $list, $item );
		}

		return $list;
	}

	private function humanizeDayDate( ExtDate $date, ?string $year, Position $position ): string {
		$months = $this->namedMonths( $date );

		if ( $months === [] ) {
			return $this->wrapForPosition( $position, $this->humanizeDayOfUnknownMonth( $date, $year ) );
		}

		$monthGroups = $this->monthsGroupedByDays( $date, $months );

		if ( count( $monthGroups ) > 1 ) {
			return $this->wrapForPosition(
				$position,
				$this->humanizeDayInTwoMonthGroups( $year, $monthGroups[0], $monthGroups[1] )
			);
		}

		$monthsAndDays = [
			$this->humanizeMonths( $months, MessageForm::InDate ),
			$this->humanizeDays( $monthGroups[0]['days'] ),
		];

		if ( count( $months ) > 1 ) {
			return $this->wrapForPosition(
				$position,
				$this->humanizeDateWithDay(
					'edtf-date-day-in-several-months',
					'edtf-date-day-in-several-months-no-year',
					$year,
					...$monthsAndDays
				)
			);
		}

		if ( $year === null ) {
			return $this->wrapForPosition(
				$position,
				$this->humanizeDateWithDay( 'edtf-date-day', 'edtf-date-day-no-year', $year, ...$monthsAndDays )
			);
		}

		return $this->messageInPosition( 'edtf-date-day', $position, fn (): array => [ $year, ...$monthsAndDays ] );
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
		return $this->message( 'edtf-day-number', (string)$day );
	}

	/**
	 * The known side of an interval with an unknown side is in its position, so that a language can word an unknown
	 * start or end as it words a known one
	 */
	private function humanizeInterval( Interval $interval, bool $withCommonEra ): string {
		if ( $interval->isNormalInterval() ) {
			return $this->humanizeRange(
				'edtf-interval',
				$interval->getStartDate(),
				$interval->getEndDate(),
				$withCommonEra
			);
		}

		if ( $interval->hasOpenEnd() ) {
			return $this->message(
				'edtf-interval-open-end',
				$this->humanizeInPosition( $interval->getStartDate(), Position::Standalone, $withCommonEra )
			);
		}

		if ( $interval->hasOpenStart() ) {
			return $this->message(
				'edtf-interval-open-start',
				$this->humanizeInPosition( $interval->getEndDate(), Position::Standalone, $withCommonEra )
			);
		}

		if ( $interval->hasUnknownEnd() ) {
			return $this->message(
				'edtf-interval-to-unknown',
				$this->humanizeInPosition( $interval->getStartDate(), Position::Start, $withCommonEra )
			);
		}

		return $this->message(
			'edtf-interval-from-unknown',
			$this->humanizeInPosition( $interval->getEndDate(), Position::End, $withCommonEra )
		);
	}

	/**
	 * A range from a date to the same date, such as 1985/1985 or {1985..1985}, reads as that date, as it has nothing
	 * else to show
	 *
	 * @param bool $withCommonEra Whether its years from year 1 on take their era, as decided for the whole humanization
	 */
	private function humanizeRange(
		string $messageKey,
		ExtDate|Season $start,
		ExtDate|Season $end,
		bool $withCommonEra
	): string {
		if ( $this->canBeTheSameDate( $start, $end ) ) {
			$standaloneStart = $this->humanizeInPosition( $start, Position::Standalone, $withCommonEra );

			if ( $standaloneStart === $this->humanizeInPosition( $end, Position::Standalone, $withCommonEra ) ) {
				return $standaloneStart;
			}
		}

		return $this->message(
			$messageKey,
			$this->humanizeInPosition( $start, Position::Start, $withCommonEra ),
			$this->humanizeInPosition( $end, Position::End, $withCommonEra )
		);
	}

	/**
	 * Dates of different years, months, days or seasons never read the same, which spares humanizing them twice
	 */
	private function canBeTheSameDate( ExtDate|Season $start, ExtDate|Season $end ): bool {
		return $this->partsOf( $start ) === $this->partsOf( $end )
			&& $this->namesOneDateOrItsSpan( $start )
			&& $this->namesOneDateOrItsSpan( $end );
	}

	/**
	 * A date with unspecified digits is one of several dates, so two of them can differ even when they read the same,
	 * as 1985-XX-12/1985-XX-12 does. Only years with unspecified last digits, such as 197X, read as the span that both
	 * sides lie in, the 1970s.
	 */
	private function namesOneDateOrItsSpan( ExtDate|Season $date ): bool {
		$unspecifiedDigit = $date->getUnspecifiedDigit();

		return $unspecifiedDigit->specified()
			|| ( $date instanceof ExtDate
				&& $date->precision() === ExtDate::PRECISION_YEAR
				&& $unspecifiedDigit->yearHasOnlyLastDigitsUnspecified() );
	}

	/**
	 * @return list<?int>
	 */
	private function partsOf( ExtDate|Season $date ): array {
		$unspecifiedYearDigits = $date->getUnspecifiedDigit()->getYear();

		return $date instanceof Season
			? [ $date->getYear(), $unspecifiedYearDigits, $date->getSeason() ]
			: [ $date->getYear(), $unspecifiedYearDigits, $date->getMonth(), $date->getDay() ];
	}

	private function humanizeDateTime( ExtDateTime $dateTime, bool $withCommonEra ): string {
		return $this->message(
			'edtf-date-time',
			$this->humanizeDate( $dateTime->getDate(), Position::Standalone, $withCommonEra ),
			$this->humanizeTime( $dateTime )
		);
	}

	private function humanizeTime( ExtDateTime $dateTime ): string {
		$time = sprintf( "%02d:%02d:%02d", $dateTime->getHour(), $dateTime->getMinute(), $dateTime->getSecond() );
		$offsetInMinutes = $dateTime->getTimezoneOffset();

		if ( $offsetInMinutes === null ) {
			return $this->message( 'edtf-time-local', $time );
		}

		if ( $offsetInMinutes === 0 ) {
			return $this->message( 'edtf-time-utc', $time );
		}

		return $this->message( 'edtf-time-offset', $time, $this->humanizeTimeZoneOffset( $offsetInMinutes ) );
	}

	private function humanizeTimeZoneOffset( int $offsetInMinutes ): string {
		$minutes = abs( $offsetInMinutes );

		return ( $offsetInMinutes < 0 ? '-' : '+' )
			. (string)intdiv( $minutes, 60 )
			. ( $minutes % 60 === 0 ? '' : sprintf( ":%02d", $minutes % 60 ) );
	}

}
