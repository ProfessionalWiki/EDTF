<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\Model\SetElement;

use EDTF\Model\ExtDate;
use EDTF\Model\Qualification;
use EDTF\Model\Set;
use EDTF\Model\SetElement\RangeSetElement;
use EDTF\Model\UnspecifiedDigit;
use InvalidArgumentException;
use OverflowException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( RangeSetElement::class )]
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

	#[DataProvider( 'endBeforeStartProvider' )]
	public function testEndCannotBeBeforeStart( ExtDate $start, ExtDate $end ): void {
		$this->expectException( InvalidArgumentException::class );
		new RangeSetElement( $start, $end );
	}

	/**
	 * @return iterable<array{ExtDate, ExtDate}>
	 */
	public static function endBeforeStartProvider(): iterable {
		yield 'in an earlier year' => [ new ExtDate( 2001, 5 ), new ExtDate( 2000, 6 ) ];
		yield 'earlier in the same year' => [ new ExtDate( 2001, 5 ), new ExtDate( 2001, 4 ) ];
		yield 'earlier in the same month' => [ new ExtDate( 2001, 5, 2 ), new ExtDate( 2001, 5, 1 ) ];
		yield 'in an earlier year after the int range of timestamps' => [
			new ExtDate( 2_000_000_000_000_000 ),
			new ExtDate( 1_000_000_000_000_000 )
		];
	}

	#[DataProvider( 'singleDateProvider' )]
	public function testRangeFromADateToItselfListsThatDate( ExtDate $date ): void {
		$range = new RangeSetElement( $date, $date );

		$this->assertEquals( [ $date ], $range->getAllDates() );
	}

	/**
	 * @return iterable<array{ExtDate}>
	 */
	public static function singleDateProvider(): iterable {
		yield 'month' => [ new ExtDate( 2001, 5 ) ];
		yield 'day' => [ new ExtDate( 2001, 5, 2 ) ];
	}

	#[DataProvider( 'rangeEndingInTheLatestYearProvider' )]
	public function testRangeEndingInTheLatestYearListsItsDates( ExtDate $start, ExtDate $end ): void {
		$range = new RangeSetElement( $start, $end );

		$this->assertEquals( [ $start, $end ], $range->getAllDates() );
	}

	/**
	 * @return iterable<array{ExtDate, ExtDate}>
	 */
	public static function rangeEndingInTheLatestYearProvider(): iterable {
		yield 'years' => [ new ExtDate( PHP_INT_MAX - 1 ), new ExtDate( PHP_INT_MAX ) ];
		yield 'months' => [ new ExtDate( PHP_INT_MAX, 11 ), new ExtDate( PHP_INT_MAX, 12 ) ];
	}

	public function testStartCannotBeApproximate(): void {
		$start = new ExtDate(
			1985,
			null,
			null,
			new Qualification( Qualification::APPROXIMATE, Qualification::UNDEFINED, Qualification::UNDEFINED )
		);
		$end = new ExtDate( 1990 );

		$this->expectException( InvalidArgumentException::class );
		new RangeSetElement( $start, $end );
	}

	public function testEndCannotHaveAnUncertainMonth(): void {
		$start = new ExtDate( 1985, 4 );
		$end = new ExtDate(
			1985,
			5,
			null,
			new Qualification( Qualification::UNDEFINED, Qualification::UNCERTAIN, Qualification::UNDEFINED )
		);

		$this->expectException( InvalidArgumentException::class );
		new RangeSetElement( $start, $end );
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

	public function testStartDayNeedsAMonth(): void {
		$start = new ExtDate( 2000, null, 5 );
		$end = new ExtDate( 2000, 3, 7 );

		$this->expectException( InvalidArgumentException::class );
		new RangeSetElement( $start, $end );
	}

	public function testEndDayNeedsAMonth(): void {
		$start = new ExtDate( 2000, 3, 5 );
		$end = new ExtDate( 2001, null, 7 );

		$this->expectException( InvalidArgumentException::class );
		new RangeSetElement( $start, $end );
	}

	public function testStartCannotHaveUnspecifiedDigits(): void {
		$start = new ExtDate( 1980, null, null, null, new UnspecifiedDigit( '198X' ) );
		$end = new ExtDate( 1995 );

		$this->expectException( InvalidArgumentException::class );
		new RangeSetElement( $start, $end );
	}

	public function testEndCannotHaveUnspecifiedDigits(): void {
		$start = new ExtDate( 1985, 1 );
		$end = new ExtDate( 1985, 10, null, null, new UnspecifiedDigit( '1985', '1X' ) );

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
