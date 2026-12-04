<?php

declare( strict_types = 1 );

namespace EDTF\Model;

use EDTF\EdtfValue;
use EDTF\Model\SetElement\SingleDateSetElement;
use EDTF\PackagePrivate\CoversTrait;
use InvalidArgumentException;
use OverflowException;
use Override;

class Set implements EdtfValue {
	use CoversTrait;

	public const MAX_DATES = 50000;

	/**
	 * @var non-empty-list<SetElement>
	 */
	private readonly array $elements;

	/**
	 * @param array<int, SetElement|ExtDate|Season> $setElements
	 */
	public static function newAllMembersSet( array $setElements ): self {
		return new self( $setElements, true );
	}

	/**
	 * @param array<int, SetElement|ExtDate|Season> $setElements
	 */
	public static function newOneMemberSet( array $setElements ): self {
		return new self( $setElements, false );
	}

	/**
	 * @param array<int, SetElement|ExtDate|Season> $setElements
	 * @throws InvalidArgumentException
	 */
	public function __construct(
		array $setElements,
		private readonly bool $isAllMembers
	) {
		if ( $setElements === [] ) {
			throw new InvalidArgumentException( 'A set needs at least one member' );
		}

		$this->elements = array_values( array_map( $this->datesToSetElements( ... ), $setElements ) );
	}

	private function datesToSetElements( SetElement|ExtDate|Season $elementOrDate ): SetElement {
		if ( $elementOrDate instanceof SetElement ) {
			return $elementOrDate;
		}

		return new SingleDateSetElement( $elementOrDate );
	}

	public function isAllMembers(): bool {
		return $this->isAllMembers;
	}

	/**
	 * @return array<int, SetElement>
	 */
	public function getElements(): array {
		return $this->elements;
	}

	/**
	 * @deprecated A set always has a member
	 */
	public function isEmpty(): bool {
		return false;
	}

	/**
	 * Computes all dates contained in the set. Ranges are expanded according to their precision.
	 * @return array<int, ExtDate|Season>
	 * @throws OverflowException when the set contains more than MAX_DATES dates
	 */
	public function getDates(): array {
		$dates = [];

		foreach ( $this->elements as $element ) {
			foreach ( $element->getAllDates() as $date ) {
				$dates[] = $date;
			}

			if ( count( $dates ) > self::MAX_DATES ) {
				throw new OverflowException( 'A set can list at most ' . self::MAX_DATES . ' dates' );
			}
		}

		return $dates;
	}

	#[Override]
	public function getMax(): int {
		return max(
			array_map(
				static fn ( SetElement $element ): int => $element->getMaxAsUnixTimestamp(),
				$this->elements
			)
		);
	}

	#[Override]
	public function getMin(): int {
		return min(
			array_map(
				static fn ( SetElement $element ): int => $element->getMinAsUnixTimestamp(),
				$this->elements
			)
		);
	}

}