<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Humanizer;

use EDTF\EdtfValue;
use EDTF\HumanizationResult;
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
		if ( $this->readsAsOneMessage( array_values( $set->getElements() ) ) ) {
			return HumanizationResult::newSimpleHumanization( $this->humanizer->humanize( $set ) );
		}

		return HumanizationResult::newStructuredHumanization(
			array_map(
				$this->capitalizer->capitalizeFirstCharacter( ... ),
				$this->humanizer->humanizeSetMembers( $set, CommonEraLabel::isNeededFor( $set ) )
			),
			$this->messageBuilder->buildMessage( $set->isAllMembers() ? 'edtf-all-of-these' : 'edtf-one-of-these' )
		);
	}

	/**
	 * A member with an open start or end reads as a clause of its own, and members of different precision run together,
	 * as a year after a day reads as that day in another year ("April 12, 1985 or 1987"), so either makes a list. The
	 * rule is the same in every language, so that the shape of a humanization does not depend on its language.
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

}
