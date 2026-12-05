<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\Model;

use EDTF\Model\ExtDate;
use EDTF\Model\Interval;
use EDTF\Model\IntervalSide;
use EDTF\Tests\UtcTimestamp;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * @package EDTF\Tests\Unit
 */
#[CoversClass( Interval::class )]
class IntervalTest extends TestCase {

	public function testCannotCreateIntervalWithTwoOpenSides(): void {
		$openSide = IntervalSide::newOpenInterval();

		$this->expectException( InvalidArgumentException::class );
		new Interval( $openSide, $openSide );
	}

	public function testNormalIntervalIsOnlyNormal(): void {
		$interval = new Interval(
			IntervalSide::newFromDate( new ExtDate( 2020, 2, 8 ) ),
			IntervalSide::newFromDate( new ExtDate( 2020, 2, 9 ) )
		);

		$this->assertTrue( $interval->isNormalInterval() );
		$this->assertFalse( $interval->isOpenInterval() );
		$this->assertFalse( $interval->isUnknownInterval() );
	}

	public function testOpenIntervalIsOnlyOpen(): void {
		$interval = new Interval(
			IntervalSide::newFromDate( new ExtDate( 2020, 2, 8 ) ),
			IntervalSide::newOpenInterval()
		);

		$this->assertFalse( $interval->isNormalInterval() );
		$this->assertTrue( $interval->isOpenInterval() );
		$this->assertFalse( $interval->isUnknownInterval() );
	}

	public function testUnknownIntervalIsOnlyUnknown(): void {
		$interval = $this->intervalWithUnknownStart();

		$this->assertFalse( $interval->isNormalInterval() );
		$this->assertFalse( $interval->isOpenInterval() );
		$this->assertTrue( $interval->isUnknownInterval() );
	}

	public function testHasStartAndEndDateForIntervalWithOpenStart(): void {
		$interval = new Interval(
			IntervalSide::newOpenInterval(),
			IntervalSide::newFromDate( new ExtDate( 2020, 2, 8 ) )
		);

		$this->assertFalse( $interval->hasStartDate() );
		$this->assertTrue( $interval->hasEndDate() );
	}

	public function testHasStartAndEndDateForIntervalWithUnknownStart(): void {
		$interval = $this->intervalWithUnknownStart();

		$this->assertFalse( $interval->hasStartDate() );
		$this->assertTrue( $interval->hasEndDate() );
	}

	public function testHasStartAndEndDateForIntervalWithOpenEnd(): void {
		$interval = new Interval(
			IntervalSide::newFromDate( new ExtDate( 2020, 2, 8 ) ),
			IntervalSide::newOpenInterval()
		);

		$this->assertFalse( $interval->hasEndDate() );
		$this->assertTrue( $interval->hasStartDate() );
	}

	public function testHasStartAndEndDateForIntervalWithUnknownEnd(): void {
		$interval = $this->intervalWithUnknownEnd();

		$this->assertFalse( $interval->hasEndDate() );
		$this->assertTrue( $interval->hasStartDate() );
	}

	public function testHasUnknownStartOrEndForIntervalWithUnknownStart(): void {
		$interval = $this->intervalWithUnknownStart();

		$this->assertTrue( $interval->hasUnknownStart() );
		$this->assertFalse( $interval->hasUnknownEnd() );
	}

	public function testHasUnknownStartOrEndForIntervalWithUnknownEnd(): void {
		$interval = $this->intervalWithUnknownEnd();

		$this->assertFalse( $interval->hasUnknownStart() );
		$this->assertTrue( $interval->hasUnknownEnd() );
	}

	private function intervalWithUnknownStart(): Interval {
		return new Interval(
			IntervalSide::newUnknownInterval(),
			IntervalSide::newFromDate( new ExtDate( 2020, 2, 8 ) )
		);
	}

	private function intervalWithUnknownEnd(): Interval {
		return new Interval(
			IntervalSide::newFromDate( new ExtDate( 2020, 2, 8 ) ),
			IntervalSide::newUnknownInterval()
		);
	}

	#[DataProvider( 'sideWithoutDateProvider' )]
	public function testGettingTheStartDateOfAnIntervalWithoutOneThrows( IntervalSide $start ): void {
		$interval = new Interval( $start, IntervalSide::newFromDate( new ExtDate( 1985 ) ) );

		$this->expectException( RuntimeException::class );
		$interval->getStartDate();
	}

	#[DataProvider( 'sideWithoutDateProvider' )]
	public function testGettingTheEndDateOfAnIntervalWithoutOneThrows( IntervalSide $end ): void {
		$interval = new Interval( IntervalSide::newFromDate( new ExtDate( 1985 ) ), $end );

		$this->expectException( RuntimeException::class );
		$interval->getEndDate();
	}

	public function testMinIsStartOfStartDate(): void {
		$this->assertSame(
			UtcTimestamp::of( '1985-04-01' ),
			$this->intervalFromApril1985ToJune1990()->getMin()
		);
	}

	public function testMaxIsEndOfEndDate(): void {
		$this->assertSame(
			UtcTimestamp::of( '1990-06-30T23:59:59' ),
			$this->intervalFromApril1985ToJune1990()->getMax()
		);
	}

	private function intervalFromApril1985ToJune1990(): Interval {
		return new Interval(
			IntervalSide::newFromDate( new ExtDate( 1985, 4 ) ),
			IntervalSide::newFromDate( new ExtDate( 1990, 6 ) )
		);
	}

	#[DataProvider( 'sideWithoutDateProvider' )]
	public function testMinWithoutStartDateIsEarliestTimestamp( IntervalSide $start ): void {
		$interval = new Interval( $start, IntervalSide::newFromDate( new ExtDate( 1985 ) ) );

		$this->assertSame( PHP_INT_MIN, $interval->getMin() );
	}

	#[DataProvider( 'sideWithoutDateProvider' )]
	public function testMaxWithoutEndDateIsLatestTimestamp( IntervalSide $end ): void {
		$interval = new Interval( IntervalSide::newFromDate( new ExtDate( 1985 ) ), $end );

		$this->assertSame( PHP_INT_MAX, $interval->getMax() );
	}

	/**
	 * @return iterable<array{IntervalSide}>
	 */
	public static function sideWithoutDateProvider(): iterable {
		yield 'open' => [ IntervalSide::newOpenInterval() ];
		yield 'unknown' => [ IntervalSide::newUnknownInterval() ];
	}

	#[DataProvider( 'endBeforeStartProvider' )]
	public function testEndCannotBeBeforeStart( ExtDate $start, ExtDate $end ): void {
		$this->expectException( InvalidArgumentException::class );
		new Interval( IntervalSide::newFromDate( $start ), IntervalSide::newFromDate( $end ) );
	}

	/**
	 * @return iterable<array{ExtDate, ExtDate}>
	 */
	public static function endBeforeStartProvider(): iterable {
		yield 'in an earlier year' => [ new ExtDate( 2021, 1, 1 ), new ExtDate( 2020, 1, 1 ) ];
		yield 'earlier in the same year' => [ new ExtDate( 1985, 6 ), new ExtDate( 1985, 4 ) ];
		yield 'in an earlier year after the int range of timestamps' => [
			new ExtDate( 2_000_000_000_000_000 ),
			new ExtDate( 1_000_000_000_000_000 )
		];
		yield 'in an earlier year before the int range of timestamps' => [
			new ExtDate( -1_000_000_000_000_000 ),
			new ExtDate( -2_000_000_000_000_000 )
		];
	}

	#[DataProvider( 'overlappingSidesProvider' )]
	public function testEndCanOverlapStart( ExtDate $start, ExtDate $end ): void {
		$this->expectNotToPerformAssertions();
		new Interval( IntervalSide::newFromDate( $start ), IntervalSide::newFromDate( $end ) );
	}

	/**
	 * @return iterable<array{ExtDate, ExtDate}>
	 */
	public static function overlappingSidesProvider(): iterable {
		yield 'the same date' => [ new ExtDate( 2020, 1, 1 ), new ExtDate( 2020, 1, 1 ) ];
		yield 'a month to the year it is in' => [ new ExtDate( 1985, 4 ), new ExtDate( 1985 ) ];
		yield 'a year to a month in it' => [ new ExtDate( 1985 ), new ExtDate( 1985, 6 ) ];
		yield 'the same year after the int range of timestamps' => [
			new ExtDate( 1_000_000_000_000_000 ),
			new ExtDate( 1_000_000_000_000_000 )
		];
	}

	#[DataProvider( 'sideWithoutDateProvider' )]
	public function testStartWithoutDateCanPrecedeADateBeforeTheIntRangeOfTimestamps( IntervalSide $start ): void {
		$this->expectNotToPerformAssertions();
		new Interval( $start, IntervalSide::newFromDate( new ExtDate( -1_000_000_000_000_000 ) ) );
	}

	#[DataProvider( 'sideWithoutDateProvider' )]
	public function testEndWithoutDateCanFollowADateAfterTheIntRangeOfTimestamps( IntervalSide $end ): void {
		$this->expectNotToPerformAssertions();
		new Interval( IntervalSide::newFromDate( new ExtDate( 1_000_000_000_000_000 ) ), $end );
	}

}
