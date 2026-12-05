<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\Model;

use EDTF\Model\ExtDate;
use EDTF\Model\Set;
use EDTF\Model\SetElement;
use EDTF\Model\SetElement\RangeSetElement;
use EDTF\Model\SetElement\SingleDateSetElement;
use InvalidArgumentException;
use OverflowException;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass( Set::class )]
#[CoversClass( SingleDateSetElement::class )]
class SetTest extends TestCase {

	public function testSetWithoutMembersIsRejected(): void {
		$this->expectException( InvalidArgumentException::class );

		new Set( [], true );
	}

	public function testIsAllMembers(): void {
		$this->assertTrue( Set::newAllMembersSet( [ new ExtDate( 2021 ) ] )->isAllMembers() );
		$this->assertFalse( Set::newOneMemberSet( [ new ExtDate( 2021 ) ] )->isAllMembers() );
	}

	public function testGetElements(): void {
		$this->assertEquals(
			[
				new SingleDateSetElement( new ExtDate( 2021 ) ),
				new SingleDateSetElement( new ExtDate( 2022 ) ),
				new RangeSetElement( new ExtDate( 1000 ), new ExtDate( 1010 ) )
			],
			Set::newAllMembersSet( [
				new ExtDate( 2021 ),
				new SingleDateSetElement( new ExtDate( 2022 ) ),
				new RangeSetElement( new ExtDate( 1000 ), new ExtDate( 1010 ) ),
			] )->getElements()
		);
	}

	public function testElementsGivenWithOtherKeysAreListedFromKeyZero(): void {
		$this->assertEquals(
			[
				new SingleDateSetElement( new ExtDate( 2021 ) ),
				new SingleDateSetElement( new ExtDate( 2022 ) ),
			],
			Set::newAllMembersSet( [ 3 => new ExtDate( 2021 ), 7 => new ExtDate( 2022 ) ] )->getElements()
		);
	}

	public function testSetOfTheMaximumNumberOfDatesListsThemAll(): void {
		$set = Set::newAllMembersSet( [
			$this->newElementWithDates( Set::MAX_DATES - 1 ),
			new ExtDate( 2021 ),
		] );

		$this->assertCount( Set::MAX_DATES, $set->getDates() );
	}

	public function testSetOfMoreThanTheMaximumNumberOfDatesCannotBeListed(): void {
		$set = Set::newAllMembersSet( [
			$this->newElementWithDates( Set::MAX_DATES ),
			new ExtDate( 2021 ),
		] );

		$this->expectException( OverflowException::class );
		$set->getDates();
	}

	private function newElementWithDates( int $count ): SetElement {
		return new class( $count ) implements SetElement {

			public function __construct( private readonly int $count ) {
			}

			#[Override]
			public function getAllDates(): array {
				return array_fill( 0, $this->count, new ExtDate( 2000 ) );
			}

			#[Override]
			public function getMinAsUnixTimestamp(): int {
				return 0;
			}

			#[Override]
			public function getMaxAsUnixTimestamp(): int {
				return 0;
			}

		};
	}

}