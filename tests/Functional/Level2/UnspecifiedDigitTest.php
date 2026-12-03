<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Functional\Level2;

use Carbon\Carbon;
use EDTF\Tests\Unit\FactoryTrait;
use PHPUnit\Framework\TestCase;

/**
 * @covers \EDTF\PackagePrivate\Parser\Parser
 * @covers \EDTF\Model\ExtDate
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
	 * @dataProvider earliestYearProvider
	 */
	public function testEarliestYearIsTheYearOfTheEarliestDateTheDigitsAllow( string $edtf, int $earliestYear ) {
		$this->assertSame( $earliestYear, $this->createExtDate( $edtf )->getEarliestYear() );
	}

	public function earliestYearProvider(): iterable {
		yield 'positive year' => [ '19XX', 1900 ];
		yield 'negative year' => [ '-19XX', -1999 ];
		yield 'negative leap day' => [ '-19X4-02-29', -1984 ];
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