<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\Model;

use EDTF\Model\ExtDate;
use EDTF\Model\Set;
use EDTF\Model\SetElement;
use EDTF\Model\SetElement\RangeSetElement;
use EDTF\Model\SetElement\SingleDateSetElement;
use OverflowException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass( Set::class )]
#[CoversClass( SingleDateSetElement::class )]
class SetTest extends TestCase {

	public function testIsEmpty(): void {
		$this->assertTrue( Set::newAllMembersSet( [] )->isEmpty() );
		$this->assertFalse( Set::newAllMembersSet( [ new ExtDate( 2021 ) ] )->isEmpty() );
	}

	public function testIsAllMembers(): void {
		$this->assertTrue( Set::newAllMembersSet( [] )->isAllMembers() );
		$this->assertFalse( Set::newOneMemberSet( [] )->isAllMembers() );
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

			private int $count;

			public function __construct( int $count ) {
				$this->count = $count;
			}

			public function getAllDates(): array {
				return array_fill( 0, $this->count, new ExtDate( 2000 ) );
			}

			public function getMinAsUnixTimestamp(): int {
				return 0;
			}

			public function getMaxAsUnixTimestamp(): int {
				return 0;
			}

		};
	}

}