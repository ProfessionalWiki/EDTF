<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Functional\Level2;

use Carbon\Carbon;
use EDTF\Model\ExtDate;
use EDTF\Tests\Unit\FactoryTrait;
use PHPUnit\Framework\TestCase;

/**
 * @covers \EDTF\PackagePrivate\Parser\Parser
 * @covers \EDTF\Model\ExtDate
 * @covers \EDTF\PackagePrivate\PossibleDates
 * @covers \EDTF\PackagePrivate\LeapYears
 * @package EDTF\Tests\Functional
 */
class UnspecifiedDigitTest extends TestCase {

	use FactoryTrait;

	public function testWithOneDigitYearOnly() {
		$d = $this->createExtDate( '156X-12-25' );

		$this->assertTrue( $d->unspecified() );
		$this->assertTrue( $d->unspecified( 'year' ) );
		$this->assertFalse( $d->unspecified( 'month' ) );
		$this->assertFalse( $d->unspecified( 'day' ) );

		$this->assertSame( 1560, $d->getYear() );

		$expectedMin = Carbon::create( 1560, 12, 25 )->getTimestamp();
		$this->assertSame( $expectedMin, $d->getMin() );

		$expectedMax = Carbon::create( 1569, 12, 25, 23, 59, 59 )->getTimestamp();
		$this->assertSame( $expectedMax, $d->getMax() );
	}

	public function testWithTwoDigitYear() {
		$d = $this->createExtDate( '15XX-12-25' );

		$this->assertTrue( $d->unspecified() );
		$this->assertTrue( $d->unspecified( 'year' ) );
		$this->assertFalse( $d->unspecified( 'month' ) );
		$this->assertFalse( $d->unspecified( 'day' ) );

		$this->assertSame( 1500, $d->getYear() );

		$expectedMin = Carbon::create( 1500, 12, 25 )->getTimestamp();
		$this->assertSame( $expectedMin, $d->getMin() );

		$expectedMax = Carbon::create( 1599, 12, 25, 23, 59, 59 )->getTimestamp();
		$this->assertSame( $expectedMax, $d->getMax() );
	}

	public function testUnspecifiedDigitBeforeASpecifiedOneSpansEveryYearItAllows() {
		$d = $this->createExtDate( '19X5' );

		$this->assertSame( Carbon::create( 1905, 1, 1 )->getTimestamp(), $d->getMin() );
		$this->assertSame( Carbon::create( 1995, 12, 31, 23, 59, 59 )->getTimestamp(), $d->getMax() );
	}

	public function testNegativeYearWithUnspecifiedDigitsSpansEveryYearItAllows() {
		$d = $this->createExtDate( '-19XX' );

		$this->assertSame( Carbon::create( -1999, 1, 1 )->getTimestamp(), $d->getMin() );
		$this->assertSame( Carbon::create( -1900, 12, 31, 23, 59, 59 )->getTimestamp(), $d->getMax() );
	}

	public function testLeapDayWithUnspecifiedYearDigitEndsInTheLatestLeapYearItAllows() {
		$d = $this->createExtDate( '19X4-02-29' );

		$this->assertSame( Carbon::create( 1984, 2, 29, 23, 59, 59 )->getTimestamp(), $d->getMax() );
	}

	public function testNegativeLeapDayWithUnspecifiedYearDigitStartsInTheEarliestLeapYearItAllows() {
		$d = $this->createExtDate( '-19X4-02-29' );

		$this->assertSame( Carbon::create( -1984, 2, 29 )->getTimestamp(), $d->getMin() );
	}

	/**
	 * @dataProvider earliestDateProvider
	 */
	public function testEarliestDateIsTheEarliestRealDateTheDigitsAllow( string $edtf, ExtDate $earliestDate ) {
		$this->assertEquals( $earliestDate, $this->createExtDate( $edtf )->getEarliestDate() );
	}

	public function earliestDateProvider(): iterable {
		yield 'positive year' => [ '19XX', new ExtDate( 1900, 1, 1 ) ];
		yield 'negative year' => [ '-19XX', new ExtDate( -1999, 1, 1 ) ];
		yield 'negative leap day' => [ '-19X4-02-29', new ExtDate( -1984, 2, 29 ) ];
		yield '29th of December in a year before the leap years its digits allow' => [
			'-200X-X2-29',
			new ExtDate( -2009, 12, 29 )
		];
	}

	/**
	 * @dataProvider unspecifiedMonthOrDayDigitProvider
	 */
	public function testUnspecifiedMonthOrDayDigitSpansTheRealDatesItAllows( string $edtf, string $firstDay, string $lastDay ) {
		$d = $this->createExtDate( $edtf );

		$this->assertSame( Carbon::parse( $firstDay )->getTimestamp(), $d->getMin() );
		$this->assertSame( Carbon::parse( $lastDay )->endOfDay()->getTimestamp(), $d->getMax() );
	}

	public function unspecifiedMonthOrDayDigitProvider(): iterable {
		yield 'month that can be January or November' => [ '1985-X1', '1985-01-01', '1985-11-30' ];
		yield 'month that can be February or December' => [ '2000-X2', '2000-02-01', '2000-12-31' ];
		yield 'month that can only be October' => [ '2000-X0', '2000-10-01', '2000-10-31' ];
		yield 'day that only December of February and December has' => [ '2000-X2-30', '2000-12-30', '2000-12-30' ];
		yield 'day of a 30-day month that can be the 1st, 11th or 21st' => [ '1985-04-X1', '1985-04-01', '1985-04-21' ];
		yield 'day that can be the 10th, 20th or 30th' => [ '1985-04-X0', '1985-04-10', '1985-04-30' ];
		yield 'day of February in a century whose latest leap day is not its latest date' => [ '19XX-02-X9', '1900-02-09', '1999-02-19' ];
		yield '31st of a month with an unspecified last digit' => [ '2000-0X-31', '2000-01-31', '2000-08-31' ];
	}

	public function testBoundsOfAYearWhoseManyUnspecifiedDigitsAllowNoLeapYearTakeLessThanASecond() {
		$d = $this->createExtDate( 'Y1XXXXXXXX1' );
		$start = microtime( true );

		$d->getMin();
		$d->getMax();

		$this->assertLessThan( 1, microtime( true ) - $start );
	}

	public function testPossibleMonthsLeaveOutMonthsWithoutTheDay() {
		$this->assertSame( [ 1, 3, 5, 7, 8 ], $this->createExtDate( '2000-0X-31' )->getPossibleMonths() );
	}

	public function testPossibleMonthsAreEarliestFirstWhenOnlyTheLeapDayMakesFebruaryPossible() {
		$this->assertSame( [ 2, 12 ], $this->createExtDate( '2000-X2-29' )->getPossibleMonths() );
	}

	public function testPossibleDaysLeaveOutDaysThatNoPossibleMonthHas() {
		$this->assertSame( [ 1, 11, 21 ], $this->createExtDate( '1985-04-X1' )->getPossibleDays() );
	}

	public function testPossibleDaysOfAMonthLeaveOutDaysThatMonthLacks() {
		$this->assertSame( [ 30 ], $this->createExtDate( '1985-1X-3X' )->getPossibleDaysOfMonth( 11 ) );
	}

	public function testPossibleDaysOfAMonthTheDateCannotBeInAreNone() {
		$this->assertSame( [], $this->createExtDate( '2000-0X-31' )->getPossibleDaysOfMonth( 2 ) );
	}

	/**
	 * @dataProvider precisionProvider
	 */
	public function testPrecisionCountsAMonthOrDayWithOneUnspecifiedDigit( string $edtf, string $precision ) {
		$this->assertSame( $precision, $this->createExtDate( $edtf )->precisionAsString() );
	}

	public function precisionProvider(): iterable {
		yield 'month with an unspecified first digit' => [ '2000-X0', 'month' ];
		yield 'fully unspecified month' => [ '1985-XX', 'year' ];
		yield 'day with an unspecified first digit' => [ '1985-04-X0', 'day' ];
		yield 'fully unspecified day' => [ '1985-04-XX', 'month' ];
	}

	public function testLeapDayOfMillenniumWhoseEarliestYearIsNotALeapYearSpansItsLeapYears() {
		$d = $this->createExtDate( '1XXX-02-29' );

		$this->assertSame( Carbon::create( 1004, 2, 29 )->getTimestamp(), $d->getMin() );
		$this->assertSame( Carbon::create( 1996, 2, 29, 23, 59, 59 )->getTimestamp(), $d->getMax() );
	}

	public function testNegativeLeapDayOfCenturyWhoseLatestYearIsNotALeapYearSpansItsLeapYears() {
		$d = $this->createExtDate( '-19XX-02-29' );

		$this->assertSame( Carbon::create( -1996, 2, 29 )->getTimestamp(), $d->getMin() );
		$this->assertSame( Carbon::create( -1904, 2, 29, 23, 59, 59 )->getTimestamp(), $d->getMax() );
	}

	public function testNegativeFiveDigitYearWithUnspecifiedDigitsSpansItsYears() {
		$d = $this->createExtDate( 'Y-1XXXX' );

		$this->assertSame( Carbon::create( -19999, 1, 1 )->getTimestamp(), $d->getMin() );
		$this->assertSame( Carbon::create( -10000, 12, 31, 23, 59, 59 )->getTimestamp(), $d->getMax() );
	}

	public function testDayBeforeLeapDayOfCenturyStartsInItsEarliestYear() {
		$d = $this->createExtDate( '19XX-02-28' );

		$this->assertSame( Carbon::create( 1900, 2, 28 )->getTimestamp(), $d->getMin() );
	}

	public function testWithUnspecifiedYearAndDay() {
		$d = $this->createExtDate( 'XXXX-12-XX' );

		$this->assertTrue( $d->unspecified() );
		$this->assertTrue( $d->unspecified( 'year' ) );
		$this->assertFalse( $d->unspecified( 'month' ) );
		$this->assertTrue( $d->unspecified( 'day' ) );

		$this->assertNull( $d->getYear() );
	}

	public function testMonthOfFullyUnspecifiedYearSpansThatMonthInEveryYear() {
		$d = $this->createExtDate( 'XXXX-12' );

		$this->assertSame( Carbon::create( 0, 12, 1 )->getTimestamp(), $d->getMin() );
		$this->assertSame( Carbon::create( 9999, 12, 31, 23, 59, 59 )->getTimestamp(), $d->getMax() );
	}

	public function testMonthOfNegativeFullyUnspecifiedYearSpansThatMonthInEveryYearItAllows() {
		$d = $this->createExtDate( '-XXXX-12' );

		$this->assertSame( Carbon::create( -9999, 12, 1 )->getTimestamp(), $d->getMin() );
		$this->assertSame( Carbon::create( 0, 12, 31, 23, 59, 59 )->getTimestamp(), $d->getMax() );
	}

	public function testLeapDayOfFullyUnspecifiedYearSpansEveryLeapYearItAllows() {
		$d = $this->createExtDate( 'XXXX-02-29' );

		$this->assertSame( Carbon::create( 0, 2, 29 )->getTimestamp(), $d->getMin() );
		$this->assertSame( Carbon::create( 9996, 2, 29, 23, 59, 59 )->getTimestamp(), $d->getMax() );
	}

	public function testLeapDayOfNegativeFullyUnspecifiedYearStartsInTheEarliestLeapYearItAllows() {
		$d = $this->createExtDate( '-XXXX-02-29' );

		$this->assertSame( Carbon::create( -9996, 2, 29 )->getTimestamp(), $d->getMin() );
	}

	public function testWithThreeDigitYearAndTwoDigitMonth() {
		$d = $this->createExtDate( '1XXX-XX' );

		$this->assertTrue( $d->unspecified() );
		$this->assertTrue( $d->unspecified( 'year' ) );
		$this->assertTrue( $d->unspecified( 'month' ) );
		$this->assertFalse( $d->unspecified( 'day' ) );

		$this->assertSame( 1000, $d->getYear() );
		$this->assertNull( $d->getMonth() );

		$expectedMin = Carbon::create( 1000 )->getTimestamp();
		$this->assertSame( $expectedMin, $d->getMin() );

		$expectedMax = Carbon::create( 1999, 12, 31, 23, 59, 59 )->getTimestamp();
		$this->assertSame( $expectedMax, $d->getMax() );
	}

	public function testWithThreeDigitYearOnly() {
		$d = $this->createExtDate( '1XXX-12' );

		$this->assertTrue( $d->unspecified() );
		$this->assertTrue( $d->unspecified( 'year' ) );
		$this->assertFalse( $d->unspecified( 'month' ) );
		$this->assertFalse( $d->unspecified( 'day' ) );

		$this->assertSame( 1000, $d->getYear() );
		$this->assertSame( 12, $d->getMonth() );

		$expectedMin = Carbon::create( 1000, 12 )->getTimestamp();
		$this->assertSame( $expectedMin, $d->getMin() );

		$expectedMax = Carbon::create( 1999, 12, 31, 23, 59, 59 )->getTimestamp();
		$this->assertSame( $expectedMax, $d->getMax() );
	}

	public function testWithOneDigitMonth() {
		$d = $this->createExtDate( '1984-1X' );

		$this->assertTrue( $d->unspecified() );
		$this->assertFalse( $d->unspecified( 'year' ) );
		$this->assertTrue( $d->unspecified( 'month' ) );
		$this->assertFalse( $d->unspecified( 'day' ) );

		$this->assertSame( 1984, $d->getYear() );
		$this->assertSame( 10, $d->getMonth() );

		$expectedMin = Carbon::create( 1984, 10 )->getTimestamp();
		$this->assertSame( $expectedMin, $d->getMin() );

		$expectedMax = Carbon::create( 1984, 12, 31, 23, 59, 59 )->getTimestamp();
		$this->assertSame( $expectedMax, $d->getMax() );
	}

	public function testWithThreeDigitYearAndOneDigitMonthLessThan10() {
		$d = $this->createExtDate( '1XXX-0X' );
		$this->assertTrue( $d->unspecified() );
		$this->assertTrue( $d->unspecified( 'year' ) );
		$this->assertTrue( $d->unspecified( 'month' ) );
		$this->assertFalse( $d->unspecified( 'day' ) );

		$this->assertSame( 1000, $d->getYear() );

		// TODO: implement the logic to support this case (in case of unspecified, return the least possible)
		// $this->assertSame(1, $d->getMonth());

		$expectedMin = Carbon::create( 1000 )->getTimestamp();
		$this->assertSame( $expectedMin, $d->getMin() );

		$expectedMax = Carbon::create( 1999, 9, 30, 23, 59, 59 )->getTimestamp();
		$this->assertSame( $expectedMax, $d->getMax() );
	}

}