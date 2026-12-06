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

	private const MOST_MEMBERS_IN_ONE_MESSAGE = 3;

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
		$elements = array_values( $set->getElements() );

		// Read as the date on its own, as 197X reads as some year in the 1970s, which the member of a longer set
		// shortens to the 1970s
		if ( count( $elements ) === 1 && $elements[0] instanceof SingleDateSetElement ) {
			return $this->humanize( $elements[0]->getDate() );
		}

		$isAllMembers = $set->isAllMembers();
		$withCommonEra = CommonEraLabel::isNeededFor( $set );
		$members = array_map(
			fn ( SetElement $element ): string => $this->humanizeSetElement( $element, $isAllMembers, $withCommonEra ),
			$elements
		);

		if ( $this->readsAsOneMessage( $elements ) ) {
			return HumanizationResult::newSimpleHumanization( $this->capitalizer->capitalizeFirstCharacter(
				$this->humanizer->humanizeList( $members, $isAllMembers ? 'edtf-list-and' : 'edtf-list-or' )
			) );
		}

		return HumanizationResult::newStructuredHumanization(
			array_map( $this->capitalizer->capitalizeFirstCharacter( ... ), $members ),
			$this->message( $isAllMembers ? 'edtf-all-of-these' : 'edtf-one-of-these' )
		);
	}

	/**
	 * An open end reads as a clause of its own, and members of different precision run together, as a year after a
	 * day reads as that day in another year ("April 12, 1985 or 1987"), so either makes a list. The rule is the same
	 * in every language, so that the shape of a humanization does not depend on its language.
	 *
	 * @param list<SetElement> $elements
	 */
	private function readsAsOneMessage( array $elements ): bool {
		if ( count( $elements ) === 1 ) {
			return true;
		}

		return count( $elements ) <= self::MOST_MEMBERS_IN_ONE_MESSAGE
			&& array_filter( $elements, fn ( SetElement $element ): bool => $element instanceof OpenSetElement ) === []
			&& count( array_unique( array_map( $this->precisionOf( ... ), $elements ) ) ) === 1;
	}

	/**
	 * A range has the precision of its ends, which share one
	 */
	private function precisionOf( SetElement $element ): ?string {
		if ( $element instanceof RangeSetElement ) {
			return $element->getStart()->precisionAsString();
		}

		if ( $element instanceof SingleDateSetElement ) {
			return $element->getDate()->precisionAsString();
		}

		return null;
	}

	private function message( string $key, string ...$parameters ): string {
		return $this->messageBuilder->buildMessage( $key, ...$parameters );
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

}
