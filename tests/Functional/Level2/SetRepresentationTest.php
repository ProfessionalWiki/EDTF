<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Functional\Level2;

use Carbon\Carbon;
use EDTF\Model\ExtDate;
use EDTF\Tests\Unit\FactoryTrait;
use OverflowException;
use PHPUnit\Framework\TestCase;

/**
 * @covers \EDTF\PackagePrivate\Parser\Parser
 * @covers \EDTF\Model\Set
 * @covers \EDTF\Model\SetElement\SingleDateSetElement
 * @covers \EDTF\Model\SetElement\RangeSetElement
 * @covers \EDTF\Model\SetElement\OpenSetElement
 * @package EDTF\Tests\Functional
 */
class SetRepresentationTest extends TestCase {

	use FactoryTrait;

	public function testOneOfTheYears(): void {
		$set = $this->createSet( '[1667,1668,1670..1672]' );

		$this->assertFalse( $set->isAllMembers() );

		$this->assertEquals(
			[
				new ExtDate( 1667 ),
				new ExtDate( 1668 ),
				new ExtDate( 1670 ),
				new ExtDate( 1671 ),
				new ExtDate( 1672 ),
			],
			$set->getDates()
		);

		$expectedMin = Carbon::create( 1667 )->getTimestamp();
		$this->assertSame( $expectedMin, $set->getMin() );

		$expectedMax = Carbon::create( 1672, 12, 31, 23, 59, 59 )->getTimestamp();
		$this->assertSame( $expectedMax, $set->getMax() );
	}

	public function testOneOfWithEarlierDate(): void {
		$set = $this->createSet( '[..1760-12-03]' );

		$this->assertFalse( $set->isAllMembers() );

		$this->assertEquals(
			[
				new ExtDate( 1760, 12, 3 ),
			],
			$set->getDates()
		);

		$this->assertSame( PHP_INT_MIN, $set->getMin() );

		$expectedMax = Carbon::create( 1760, 12, 3, 23, 59, 59 )->getTimestamp();
		$this->assertSame( $expectedMax, $set->getMax() );
	}

	public function testOneOfWithLaterMonth(): void {
		$set = $this->createSet( '[1760-12..]' );

		$this->assertFalse( $set->isAllMembers() );

		$this->assertEquals(
			[
				new ExtDate( 1760, 12, null ),
			],
			$set->getDates()
		);

		$expectedMin = Carbon::create( 1760, 12, 1 )->getTimestamp();
		$this->assertSame( $expectedMin, $set->getMin() );

		$this->assertSame( PHP_INT_MAX, $set->getMax() );
	}

	public function testOneOfWithLaterMonthAndPrecision(): void {
		$set = $this->createSet( '[1760-01,1760-02,1760-12..]' );

		$this->assertFalse( $set->isAllMembers() );

		$this->assertEquals(
			[
				new ExtDate( 1760, 1, null ),
				new ExtDate( 1760, 2, null ),
				new ExtDate( 1760, 12, null ),
			],
			$set->getDates()
		);

		$expectedMin = Carbon::create( 1760 )->getTimestamp();
		$this->assertSame( $expectedMin, $set->getMin() );

		$this->assertSame( PHP_INT_MAX, $set->getMax() );
	}

	public function testOneOfWithYearPrecisionOrYearMonthPrecision(): void {
		$set = $this->createSet( '[1667,1760-12]' );

		$this->assertFalse( $set->isAllMembers() );

		$this->assertEquals(
			[
				new ExtDate( 1667, null, null ),
				new ExtDate( 1760, 12, null ),
			],
			$set->getDates()
		);

		$expectedMin = Carbon::create( 1667 )->getTimestamp();
		$this->assertSame( $expectedMin, $set->getMin() );

		$expectedMax = Carbon::create( 1760, 12, 31, 23, 59, 59 )->getTimestamp();
		$this->assertSame( $expectedMax, $set->getMax() );
	}

	public function testOneOfWithYearOnlyPrecisionAndEarlier(): void {
		$set = $this->createSet( '[..1984]' );

		$this->assertFalse( $set->isAllMembers() );

		$this->assertEquals(
			[
				new ExtDate( 1984, null, null ),
			],
			$set->getDates()
		);

		$this->assertSame( PHP_INT_MIN, $set->getMin() );

		$expectedMax = Carbon::create( 1984, 12, 31, 23, 59, 59 )->getTimestamp();
		$this->assertSame( $expectedMax, $set->getMax() );
	}

	public function testAllMembersWithAllOfTheYears(): void {
		$set = $this->createSet( '{1667,1668,1670..1672}' );
		$lists = $set->getDates();

		$this->assertTrue( $set->isAllMembers() );

		$this->assertCount( 5, $lists );

		$expectedMin = Carbon::create( 1667 )->getTimestamp();
		$this->assertSame( $expectedMin, $set->getMin() );

		$expectedMax = Carbon::create( 1672, 12, 31, 23, 59, 59 )->getTimestamp();
		$this->assertSame( $expectedMax, $set->getMax() );
	}

	public function testAllMembersWithYearAndYearMonthPrecision(): void {
		$set = $this->createSet( '{1960,1961-12}' );
		$lists = $set->getDates();

		$this->assertTrue( $set->isAllMembers() );

		$this->assertCount( 2, $lists );

		$expectedMin = Carbon::create( 1960 )->getTimestamp();
		$this->assertSame( $expectedMin, $set->getMin() );

		$expectedMax = Carbon::create( 1961, 12, 31, 23, 59, 59 )->getTimestamp();
		$this->assertSame( $expectedMax, $set->getMax() );
	}

	public function testAllMembersWithYearOnlyPrecisionAndEarlier(): void {
		$set = $this->createSet( '{..1984}' );
		$lists = $set->getDates();

		$this->assertTrue( $set->isAllMembers() );

		$this->assertCount( 1, $lists );

		$this->assertSame( PHP_INT_MIN, $set->getMin() );

		$expectedMax = Carbon::create( 1984, 12, 31, 23, 59, 59 )->getTimestamp();
		$this->assertSame( $expectedMax, $set->getMax() );
	}

	public function testOpenMiddleWithMonthsPrecisionWithinAYear(): void {
		$this->assertEquals(
			[
				new ExtDate( 2020, 1, null ),
				new ExtDate( 2020, 2, null ),
				new ExtDate( 2020, 3, null ),
				new ExtDate( 2020, 4, null ),
			],
			$this->createSet( '{2020-01..2020-04}' )->getDates()
		);
	}

	public function testOpenMiddleWithMonthsPrecisionCrossingOneYear(): void {
		$this->assertEquals(
			[
				new ExtDate( 2020, 9, null ),
				new ExtDate( 2020, 10, null ),
				new ExtDate( 2020, 11, null ),
				new ExtDate( 2020, 12, null ),
				new ExtDate( 2021, 1, null ),
				new ExtDate( 2021, 2, null ),
			],
			$this->createSet( '{2020-09..2021-02}' )->getDates()
		);
	}

	public function testOpenMiddleWithMonthsPrecisionCrossingTwoYears(): void {
		$this->assertEquals(
			[
				new ExtDate( 2020, 9, null ),
				new ExtDate( 2020, 10, null ),
				new ExtDate( 2020, 11, null ),
				new ExtDate( 2020, 12, null ),
				new ExtDate( 2021, 1, null ),
				new ExtDate( 2021, 2, null ),
				new ExtDate( 2021, 3, null ),
				new ExtDate( 2021, 4, null ),
				new ExtDate( 2021, 5, null ),
				new ExtDate( 2021, 6, null ),
				new ExtDate( 2021, 7, null ),
				new ExtDate( 2021, 8, null ),
				new ExtDate( 2021, 9, null ),
				new ExtDate( 2021, 10, null ),
				new ExtDate( 2021, 11, null ),
				new ExtDate( 2021, 12, null ),
				new ExtDate( 2022, 1, null ),
				new ExtDate( 2022, 2, null ),
			],
			$this->createSet( '{2020-09..2022-02}' )->getDates()
		);
	}

	public function testOpenMiddleWithDayPrecisionWithinAMonth(): void {
		$this->assertEquals(
			[
				new ExtDate( 2020, 1, 3 ),
				new ExtDate( 2020, 1, 4 ),
				new ExtDate( 2020, 1, 5 ),
			],
			$this->createSet( '{2020-01-03..2020-01-05}' )->getDates()
		);
	}

	public function testOpenMiddleWithDayPrecisionCrossingMonthWithinAYear(): void {
		$this->assertEquals(
			[
				new ExtDate( 2020, 1, 31 ),
				new ExtDate( 2020, 2, 1 ),
				new ExtDate( 2020, 2, 2 ),
			],
			$this->createSet( '{2020-01-31..2020-02-02}' )->getDates()
		);
	}

	public function testOpenMiddleWithDayPrecisionCrossingOneYear(): void {
		$set = $this->createSet( '{1985-01-01..1986-01-01}' );
		$this->assertCount(
			366,
			$set->getDates()
		);
		$this->assertEquals(
			new ExtDate( 1985, 1, 1 ),
			$set->getDates()[0]
		);
		$this->assertEquals(
			new ExtDate( 1986, 1, 1 ),
			$set->getDates()[365]
		);
	}

	public function testOpenMiddleWithDayPrecisionCrossingOneYearAndMonth(): void {
		$set = $this->createSet( '{1987-01-01..1988-02-25}' );
		$this->assertCount(
			421,
			$set->getDates()
		);
		$this->assertEquals(
			new ExtDate( 1987, 1, 1 ),
			$set->getDates()[0]
		);
		$this->assertEquals(
			new ExtDate( 1988, 2, 25 ),
			$set->getDates()[420]
		);
	}

	public function testOpenMiddleWithDayPrecisionCrossingOneMultipleYears(): void {
		$set = $this->createSet( '{2001-01-02..2003-01-02}' );
		$this->assertCount(
			731,
			$set->getDates()
		);
		$this->assertEquals(
			new ExtDate( 2001, 1, 2 ),
			$set->getDates()[0]
		);
		$this->assertEquals(
			new ExtDate( 2003, 1, 2 ),
			$set->getDates()[730]
		);
	}

	public function testRangeOfDaysIntoAnEarlierMonthOfTheNextYearListsEveryDay(): void {
		$dates = $this->createSet( '{2000-12-30..2001-02-02}' )->getDates();

		$this->assertCount( 35, $dates );
		$this->assertEquals( new ExtDate( 2001, 2, 2 ), end( $dates ) );
	}

	public function testRangeOfDaysIntoALaterMonthOfTheNextYearListsEveryDay(): void {
		$dates = $this->createSet( '{2000-02-10..2001-03-05}' )->getDates();

		$this->assertCount( 390, $dates );
		$this->assertEquals( new ExtDate( 2001, 3, 5 ), end( $dates ) );
	}

	/**
	 * @dataProvider rangeOfMoreThanTheMaximumNumberOfDatesProvider
	 */
	public function testRangeOfMoreThanTheMaximumNumberOfDatesCannotBeListed( string $edtf ): void {
		$set = $this->createSet( $edtf );

		$this->expectException( OverflowException::class );
		$set->getDates();
	}

	public function rangeOfMoreThanTheMaximumNumberOfDatesProvider(): iterable {
		yield 'years' => [ '{0001..Y999999999}' ];
		yield 'months' => [ '{0001-01..9999-12}' ];
		yield 'days' => [ '{0001-01-01..9999-12-31}' ];
	}

	public function testRangeOfMonthsInTheFirstTenRunsFromTheirFirstMonth() {
		$dates = $this->createSet( '{1985-0X..1986-0X}' )->getDates();

		$this->assertEquals( new ExtDate( 1985, 1 ), $dates[0] );
		$this->assertEquals( new ExtDate( 1986, 1 ), end( $dates ) );
	}

	public function testRangeOfDaysInTheFirstTenRunsFromTheirFirstDay() {
		$dates = $this->createSet( '{1985-04-0X..1985-04-1X}' )->getDates();

		$this->assertEquals( new ExtDate( 1985, 4, 1 ), $dates[0] );
		$this->assertEquals( new ExtDate( 1985, 4, 10 ), end( $dates ) );
	}

	/**
	 * @dataProvider rangeWithUnspecifiedFirstDigitProvider
	 */
	public function testRangeWithUnspecifiedFirstDigitRunsFromTheFirstDateItAllows( string $edtf, ExtDate $first ) {
		$this->assertEquals( $first, $this->createSet( $edtf )->getDates()[0] );
	}

	public function rangeWithUnspecifiedFirstDigitProvider(): iterable {
		yield 'month that can only be October' => [ '{2000-X0..2001-02}', new ExtDate( 2000, 10 ) ];
		yield 'day that can be the 10th, 20th or 30th' => [ '{1985-04-X0..1985-05-02}', new ExtDate( 1985, 4, 10 ) ];
		yield '29th of December in a year before the leap years its digits allow' => [
			'{-200X-X2-29..-1999-01-02}',
			new ExtDate( -2009, 12, 29 )
		];
	}

	/**
	 * @dataProvider rangeWithUnspecifiedYearDigitsProvider
	 */
	public function testRangeWithUnspecifiedYearDigitsRunsFromTheirEarliestYear(
		string $edtf,
		ExtDate $first,
		ExtDate $last
	) {
		$dates = $this->createSet( $edtf )->getDates();

		$this->assertEquals( $first, $dates[0] );
		$this->assertEquals( $last, end( $dates ) );
	}

	public function rangeWithUnspecifiedYearDigitsProvider(): iterable {
		yield 'positive years' => [ '{19XX..20XX}', new ExtDate( 1900 ), new ExtDate( 2000 ) ];
		yield 'negative years' => [ '{-19XX..-18XX}', new ExtDate( -1999 ), new ExtDate( -1899 ) ];
		yield 'months' => [ '{-19XX-05..-18XX-03}', new ExtDate( -1999, 5 ), new ExtDate( -1899, 3 ) ];
		yield 'days' => [ '{-199X-04-15..-198X-01-02}', new ExtDate( -1999, 4, 15 ), new ExtDate( -1989, 1, 2 ) ];
		yield 'leap days' => [
			'{-196X-02-29..-194X-02-29}',
			new ExtDate( -1968, 2, 29 ),
			new ExtDate( -1948, 2, 29 )
		];
	}
}