<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Humanizer;

use EDTF\EdtfValue;
use EDTF\HumanizationResult;
use EDTF\Model\ExtDate;
use EDTF\Model\Set;
use EDTF\Model\SetElement;
use EDTF\Model\SetElement\OpenSetElement;
use EDTF\Model\SetElement\RangeSetElement;
use EDTF\Model\SetElement\SingleDateSetElement;
use EDTF\PackagePrivate\Humanizer\Internationalization\Capitalizer;
use EDTF\PackagePrivate\Humanizer\Internationalization\MessageBuilder;
use EDTF\StructuredHumanizer;
use Override;

final class PrivateStructuredHumanizer implements StructuredHumanizer {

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
		private readonly InternationalizedHumanizer $humanizer,
		private readonly MessageBuilder $messageBuilder,
		private readonly Capitalizer $capitalizer
	) {
	}

	#[Override]
	public function humanize( EdtfValue $edtf ): HumanizationResult {
		if ( $edtf instanceof Set ) {
			return $this->humanizeSet( $edtf );
		}

		$humanized = $this->humanizer->humanize( $edtf );

		if ( $humanized === '' ) {
			return HumanizationResult::newNonHumanized();
		}

		return HumanizationResult::newSimpleHumanization( $humanized );
	}

	private function humanizeSet( Set $set ): HumanizationResult {
		$withCommonEra = CommonEraLabel::isNeededFor( $set );

		if ( count( $set->getElements() ) === 1 ) {
			$element = $set->getElements()[0];

			if ( $element instanceof OpenSetElement || $this->isRangeOfSeveralDates( $element ) ) {
				return $this->newCapitalizedHumanization(
					$this->humanizeSetElement( $element, $set->isAllMembers(), $withCommonEra )
				);
			}
		}

		$humanizedDates = $this->getHumanizedDatesFromSet( $set, $withCommonEra );

		if ( $humanizedDates->shouldUseList() ) {
			return HumanizationResult::newStructuredHumanization(
				array_map( $this->capitalizer->capitalizeFirstCharacter( ... ), $humanizedDates->humanizedDates ),
				$this->message( $set->isAllMembers() ? 'edtf-all-of-these' : 'edtf-one-of-these' )
			);
		}

		return $this->newCapitalizedHumanization(
			$this->humanizeSetDatesToSingleMessage( $humanizedDates, $set->isAllMembers() )
		);
	}

	private function newCapitalizedHumanization( string $humanization ): HumanizationResult {
		return HumanizationResult::newSimpleHumanization( $this->capitalizer->capitalizeFirstCharacter( $humanization ) );
	}

	private function isRangeOfSeveralDates( SetElement $element ): bool {
		return $element instanceof RangeSetElement && !$this->isRangeOfOneDate( $element );
	}

	private function isRangeOfOneDate( RangeSetElement $range ): bool {
		$start = $range->getStart();
		$end = $range->getEnd();

		return [ $start->getYear(), $start->getMonth(), $start->getDay() ]
			=== [ $end->getYear(), $end->getMonth(), $end->getDay() ];
	}

	private function message( string $key, string ...$parameters ): string {
		return $this->messageBuilder->buildMessage( $key, ...$parameters );
	}

	private function getHumanizedDatesFromSet( Set $set, bool $withCommonEra ): HumanizedSetDates {
		$humanizedDates = [];

		foreach ( $set->getElements() as $setElement ) {
			$humanizedDates[] = $this->humanizeSetElement( $setElement, $set->isAllMembers(), $withCommonEra );
		}

		return new HumanizedSetDates( $humanizedDates );
	}

	private function humanizeSetElement( SetElement $setElement, bool $isAllMembers, bool $withCommonEra ): string {
		if ( $setElement instanceof SingleDateSetElement ) {
			return $this->humanizer->humanizeWithinPhrase( $setElement->getDate(), $withCommonEra );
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
		if ( $this->isRangeOfOneDate( $rangeSetElement ) ) {
			return $this->humanizer->humanizeWithinPhrase( $rangeSetElement->getStart(), $withCommonEra );
		}

		$precision = $rangeSetElement->getStart()->precision();

		return $this->humanizer->humanizeRange(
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
		$humanizedDate = $this->humanizer->humanizeWithinPhrase( $openSetElement->getDate(), $withCommonEra );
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

	private function humanizeSetDatesToSingleMessage( HumanizedSetDates $humanizedDates, bool $isAllMembers ): string {
		if ( count( $humanizedDates->humanizedDates ) === 2 ) {
			return $this->message(
				$isAllMembers ? 'edtf-both-dates' : 'edtf-one-of-two-dates',
				$humanizedDates->humanizedDates[0],
				$humanizedDates->humanizedDates[1]
			);
		}

		return $this->message(
			$isAllMembers ? 'edtf-inline-all-of-these' : 'edtf-inline-one-of-these',
			implode( ', ', $humanizedDates->humanizedDates )
		);
	}

}
