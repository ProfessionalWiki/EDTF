<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Functional\Level2;

use EDTF\Model\ExtDate;
use EDTF\Model\UnspecifiedDigit;
use EDTF\PackagePrivate\LeapYears;
use EDTF\PackagePrivate\Parser\Parser;
use EDTF\PackagePrivate\PossibleDates;
use EDTF\Tests\Unit\FactoryTrait;
use EDTF\Tests\UtcTimestamp;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @package EDTF\Tests\Functional
 */
#[CoversClass( Parser::class )]
#[CoversClass( ExtDate::class )]
#[CoversClass( PossibleDates::class )]
#[CoversClass( LeapYears::class )]
class UnspecifiedDigitTest extends TestCase {

	use FactoryTrait;

	public function testWithOneDigitYearOnly(): void {
		$d = $this->createExtDate( '156X-12-25' );

		$this->assertTrue( $d->unspecified() );
		$this->assertTrue( $d->unspecified( 'year' ) );
		$this->assertFalse( $d->unspecified( 'month' ) );
		$this->assertFalse( $d->unspecified( 'day' ) );

		$this->assertSame( 1560, $d->getYear() );

		$expectedMin = UtcTimestamp::of( '1560-12-25' );
		$this->assertSame( $expectedMin, $d->getMin() );

		$expectedMax = UtcTimestamp::of( '1569-12-25T23:59:59' );
		$this->assertSame( $expectedMax, $d->getMax() );
	}

	public function testWithTwoDigitYear(): void {
		$d = $this->createExtDate( '15XX-12-25' );

		$this->assertTrue( $d->unspecified() );
		$this->assertTrue( $d->unspecified( 'year' ) );
		$this->assertFalse( $d->unspecified( 'month' ) );
		$this->assertFalse( $d->unspecified( 'day' ) );

		$this->assertSame( 1500, $d->getYear() );

		$expectedMin = UtcTimestamp::of( '1500-12-25' );
		$this->assertSame( $expectedMin, $d->getMin() );

		$expectedMax = UtcTimestamp::of( '1599-12-25T23:59:59' );
		$this->assertSame( $expectedMax, $d->getMax() );
	}

	public function testUnspecifiedDigitBeforeASpecifiedOneSpansEveryYearItAllows(): void {
		$d = $this->createExtDate( '19X5' );

		$this->assertSame( UtcTimestamp::of( '1905-01-01' ), $d->getMin() );
		$this->assertSame( UtcTimestamp::of( '1995-12-31T23:59:59' ), $d->getMax() );
	}

	public function testNegativeYearWithUnspecifiedDigitsSpansEveryYearItAllows(): void {
		$d = $this->createExtDate( '-19XX' );

		$this->assertSame( UtcTimestamp::of( '-1999-01-01' ), $d->getMin() );
		$this->assertSame( UtcTimestamp::of( '-1900-12-31T23:59:59' ), $d->getMax() );
	}

	public function testLeapDayWithUnspecifiedYearDigitEndsInTheLatestLeapYearItAllows(): void {
		$d = $this->createExtDate( '19X4-02-29' );

		$this->assertSame( UtcTimestamp::of( '1984-02-29T23:59:59' ), $d->getMax() );
	}

	public function testNegativeLeapDayWithUnspecifiedYearDigitStartsInTheEarliestLeapYearItAllows(): void {
		$d = $this->createExtDate( '-19X4-02-29' );

		$this->assertSame( UtcTimestamp::of( '-1984-02-29' ), $d->getMin() );
	}

	public function testTwentyNinthOfFebruaryOrDecemberStartsInDecemberOfAnEarliestYearThatIsNoLeapYear(): void {
		$d = $this->createExtDate( '-200X-X2-29' );

		$this->assertSame( UtcTimestamp::of( '-2009-12-29' ), $d->getMin() );
	}

	#[DataProvider( 'unspecifiedMonthOrDayDigitProvider' )]
	public function testUnspecifiedMonthOrDayDigitSpansTheRealDatesItAllows( string $edtf, string $firstDay, string $lastDay ): void {
		$d = $this->createExtDate( $edtf );

		$this->assertSame( UtcTimestamp::of( $firstDay ), $d->getMin() );
		$this->assertSame( UtcTimestamp::of( $lastDay . 'T23:59:59' ), $d->getMax() );
	}

	/**
	 * @return iterable<array{string, string, string}>
	 */
	public static function unspecifiedMonthOrDayDigitProvider(): iterable {
		yield 'month that can be January or November' => [ '1985-X1', '1985-01-01', '1985-11-30' ];
		yield 'month that can be February or December' => [ '2000-X2', '2000-02-01', '2000-12-31' ];
		yield 'month that can only be October' => [ '2000-X0', '2000-10-01', '2000-10-31' ];
		yield 'day that only December of February and December has' => [ '2000-X2-30', '2000-12-30', '2000-12-30' ];
		yield 'day of a 30-day month that can be the 1st, 11th or 21st' => [ '1985-04-X1', '1985-04-01', '1985-04-21' ];
		yield 'day that can be the 10th, 20th or 30th' => [ '1985-04-X0', '1985-04-10', '1985-04-30' ];
		yield 'day of February in a century whose latest leap day is not its latest date' => [ '19XX-02-X9', '1900-02-09', '1999-02-19' ];
		yield '31st of a month with an unspecified last digit' => [ '2000-0X-31', '2000-01-31', '2000-08-31' ];
	}

	public function testBoundsOfAYearWhoseManyUnspecifiedDigitsAllowNoLeapYearTakeLessThanASecond(): void {
		$d = new ExtDate( 1000000001, null, null, null, new UnspecifiedDigit( '1XXXXXXXX1' ) );
		$start = microtime( true );

		$d->getMin();
		$d->getMax();

		$this->assertLessThan( 1, microtime( true ) - $start );
	}

	public function testPossibleMonthsLeaveOutMonthsWithoutTheDay(): void {
		$this->assertSame( [ 1, 3, 5, 7, 8 ], $this->createExtDate( '2000-0X-31' )->getPossibleMonths() );
	}

	public function testPossibleMonthsAreEarliestFirstWhenOnlyTheLeapDayMakesFebruaryPossible(): void {
		$this->assertSame( [ 2, 12 ], $this->createExtDate( '2000-X2-29' )->getPossibleMonths() );
	}

	public function testPossibleDaysLeaveOutDaysThatNoPossibleMonthHas(): void {
		$this->assertSame( [ 1, 11, 21 ], $this->createExtDate( '1985-04-X1' )->getPossibleDays() );
	}

	public function testPossibleDaysOfAMonthLeaveOutDaysThatMonthLacks(): void {
		$this->assertSame( [ 30 ], $this->createExtDate( '1985-1X-3X' )->getPossibleDaysOfMonth( 11 ) );
	}

	public function testPossibleDaysOfAMonthTheDateCannotBeInAreNone(): void {
		$this->assertSame( [], $this->createExtDate( '2000-0X-31' )->getPossibleDaysOfMonth( 2 ) );
	}

	#[DataProvider( 'precisionProvider' )]
	public function testPrecisionCountsAMonthOrDayWithOneUnspecifiedDigit( string $edtf, string $precision ): void {
		$this->assertSame( $precision, $this->createExtDate( $edtf )->precisionAsString() );
	}

	/**
	 * @return iterable<array{string, string}>
	 */
	public static function precisionProvider(): iterable {
		yield 'month with an unspecified first digit' => [ '2000-X0', 'month' ];
		yield 'fully unspecified month' => [ '1985-XX', 'year' ];
		yield 'day with an unspecified first digit' => [ '1985-04-X0', 'day' ];
		yield 'fully unspecified day' => [ '1985-04-XX', 'month' ];
	}

	public function testLeapDayOfMillenniumWhoseEarliestYearIsNotALeapYearSpansItsLeapYears(): void {
		$d = $this->createExtDate( '1XXX-02-29' );

		$this->assertSame( UtcTimestamp::of( '1004-02-29' ), $d->getMin() );
		$this->assertSame( UtcTimestamp::of( '1996-02-29T23:59:59' ), $d->getMax() );
	}

	public function testNegativeLeapDayOfCenturyWhoseLatestYearIsNotALeapYearSpansItsLeapYears(): void {
		$d = $this->createExtDate( '-19XX-02-29' );

		$this->assertSame( UtcTimestamp::of( '-1996-02-29' ), $d->getMin() );
		$this->assertSame( UtcTimestamp::of( '-1904-02-29T23:59:59' ), $d->getMax() );
	}

	public function testDayBeforeLeapDayOfCenturyStartsInItsEarliestYear(): void {
		$d = $this->createExtDate( '19XX-02-28' );

		$this->assertSame( UtcTimestamp::of( '1900-02-28' ), $d->getMin() );
	}

	public function testWithUnspecifiedYearAndDay(): void {
		$d = $this->createExtDate( 'XXXX-12-XX' );

		$this->assertTrue( $d->unspecified() );
		$this->assertTrue( $d->unspecified( 'year' ) );
		$this->assertFalse( $d->unspecified( 'month' ) );
		$this->assertTrue( $d->unspecified( 'day' ) );

		$this->assertNull( $d->getYear() );
	}

	public function testMonthOfFullyUnspecifiedYearSpansThatMonthInEveryYear(): void {
		$d = $this->createExtDate( 'XXXX-12' );

		$this->assertSame( UtcTimestamp::of( '0000-12-01' ), $d->getMin() );
		$this->assertSame( UtcTimestamp::of( '9999-12-31T23:59:59' ), $d->getMax() );
	}

	public function testMonthOfNegativeFullyUnspecifiedYearSpansThatMonthInEveryYearItAllows(): void {
		$d = $this->createExtDate( '-XXXX-12' );

		$this->assertSame( UtcTimestamp::of( '-9999-12-01' ), $d->getMin() );
		$this->assertSame( UtcTimestamp::of( '0000-12-31T23:59:59' ), $d->getMax() );
	}

	public function testLeapDayOfFullyUnspecifiedYearSpansEveryLeapYearItAllows(): void {
		$d = $this->createExtDate( 'XXXX-02-29' );

		$this->assertSame( UtcTimestamp::of( '0000-02-29' ), $d->getMin() );
		$this->assertSame( UtcTimestamp::of( '9996-02-29T23:59:59' ), $d->getMax() );
	}

	public function testLeapDayOfNegativeFullyUnspecifiedYearStartsInTheEarliestLeapYearItAllows(): void {
		$d = $this->createExtDate( '-XXXX-02-29' );

		$this->assertSame( UtcTimestamp::of( '-9996-02-29' ), $d->getMin() );
	}

	public function testWithThreeDigitYearAndTwoDigitMonth(): void {
		$d = $this->createExtDate( '1XXX-XX' );

		$this->assertTrue( $d->unspecified() );
		$this->assertTrue( $d->unspecified( 'year' ) );
		$this->assertTrue( $d->unspecified( 'month' ) );
		$this->assertFalse( $d->unspecified( 'day' ) );

		$this->assertSame( 1000, $d->getYear() );
		$this->assertNull( $d->getMonth() );

		$expectedMin = UtcTimestamp::of( '1000-01-01' );
		$this->assertSame( $expectedMin, $d->getMin() );

		$expectedMax = UtcTimestamp::of( '1999-12-31T23:59:59' );
		$this->assertSame( $expectedMax, $d->getMax() );
	}

	public function testWithThreeDigitYearOnly(): void {
		$d = $this->createExtDate( '1XXX-12' );

		$this->assertTrue( $d->unspecified() );
		$this->assertTrue( $d->unspecified( 'year' ) );
		$this->assertFalse( $d->unspecified( 'month' ) );
		$this->assertFalse( $d->unspecified( 'day' ) );

		$this->assertSame( 1000, $d->getYear() );
		$this->assertSame( 12, $d->getMonth() );

		$expectedMin = UtcTimestamp::of( '1000-12-01' );
		$this->assertSame( $expectedMin, $d->getMin() );

		$expectedMax = UtcTimestamp::of( '1999-12-31T23:59:59' );
		$this->assertSame( $expectedMax, $d->getMax() );
	}

	public function testWithOneDigitMonth(): void {
		$d = $this->createExtDate( '1984-1X' );

		$this->assertTrue( $d->unspecified() );
		$this->assertFalse( $d->unspecified( 'year' ) );
		$this->assertTrue( $d->unspecified( 'month' ) );
		$this->assertFalse( $d->unspecified( 'day' ) );

		$this->assertSame( 1984, $d->getYear() );
		$this->assertSame( 10, $d->getMonth() );

		$expectedMin = UtcTimestamp::of( '1984-10-01' );
		$this->assertSame( $expectedMin, $d->getMin() );

		$expectedMax = UtcTimestamp::of( '1984-12-31T23:59:59' );
		$this->assertSame( $expectedMax, $d->getMax() );
	}

	public function testWithThreeDigitYearAndOneDigitMonthLessThan10(): void {
		$d = $this->createExtDate( '1XXX-0X' );
		$this->assertTrue( $d->unspecified() );
		$this->assertTrue( $d->unspecified( 'year' ) );
		$this->assertTrue( $d->unspecified( 'month' ) );
		$this->assertFalse( $d->unspecified( 'day' ) );

		$this->assertSame( 1000, $d->getYear() );

		// TODO: implement the logic to support this case (in case of unspecified, return the least possible)
		// $this->assertSame(1, $d->getMonth());

		$expectedMin = UtcTimestamp::of( '1000-01-01' );
		$this->assertSame( $expectedMin, $d->getMin() );

		$expectedMax = UtcTimestamp::of( '1999-09-30T23:59:59' );
		$this->assertSame( $expectedMax, $d->getMax() );
	}

}