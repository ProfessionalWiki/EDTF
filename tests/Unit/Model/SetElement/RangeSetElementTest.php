<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\Model\SetElement;

use EDTF\Model\ExtDate;
use EDTF\Model\Set;
use EDTF\Model\SetElement\RangeSetElement;
use InvalidArgumentException;
use OverflowException;
use PHPUnit\Framework\TestCase;

/**
 * @covers \EDTF\Model\SetElement\RangeSetElement
 */
class RangeSetElementTest extends TestCase {

	public function testPrecisionMustMatch(): void {
		$this->expectException( InvalidArgumentException::class );

		new RangeSetElement(
			new ExtDate( 2000 ),
			new ExtDate( 2020, 4 )
		);
	}

	public function testGetters(): void {
		$rangeElement = new RangeSetElement(
			new ExtDate( 2000, 1 ),
			new ExtDate( 2020, 4 )
		);

		$this->assertEquals(
			new ExtDate( 2000, 1 ),
			$rangeElement->getStart()
		);

		$this->assertEquals(
			new ExtDate( 2020, 4 ),
			$rangeElement->getEnd()
		);
	}

	public function testEndCannotBeBeforeStart(): void {
		$this->expectException( InvalidArgumentException::class );

		new RangeSetElement(
			new ExtDate( 2001, 5 ),
			new ExtDate( 2000, 6 )
		);
	}

	public function testEndCannotEqualStart(): void {
		$this->expectException( InvalidArgumentException::class );

		new RangeSetElement(
			new ExtDate( 2001, 5 ),
			new ExtDate( 2001, 5 )
		);
	}

	public function testStartNeedsAYear(): void {
		$start = new ExtDate( null, 12, 30 );
		$end = new ExtDate( 1980, 1, 2 );

		$this->expectException( InvalidArgumentException::class );
		new RangeSetElement( $start, $end );
	}

	public function testEndNeedsAYear(): void {
		$start = new ExtDate( 1960, 1, 1 );
		$end = new ExtDate( null, 12, 31 );

		$this->expectException( InvalidArgumentException::class );
		new RangeSetElement( $start, $end );
	}

	public function testRangeOfTheMaximumNumberOfDatesListsThemAll(): void {
		$range = new RangeSetElement( new ExtDate( 1 ), new ExtDate( Set::MAX_DATES ) );

		$this->assertCount( Set::MAX_DATES, $range->getAllDates() );
	}

	public function testRangeOfMoreThanTheMaximumNumberOfDatesCannotBeListed(): void {
		$range = new RangeSetElement( new ExtDate( 1 ), new ExtDate( Set::MAX_DATES + 1 ) );

		$this->expectException( OverflowException::class );
		$range->getAllDates();
	}
}
