<?php

namespace EDTF\Tests\Functional\Level2;

use EDTF\Tests\Unit\FactoryTrait;
use PHPUnit\Framework\TestCase;

/**
 * @covers \EDTF\PackagePrivate\Parser\Parser
 * @covers \EDTF\Model\Interval
 * @package EDTF\Tests\Functional
 */
class SignificantDigitsTest extends TestCase {

	use FactoryTrait;

	public function testWithEstimatedYear() {
		$i = $this->createInterval( '1950S2' );

		$this->assertSame( 1900, $i->getStartDate()->getYear() );
		$this->assertSame( 1999, $i->getEndDate()->getYear() );
		$this->assertSame( 2, $i->getSignificantDigit() );
		$this->assertSame( 1950, $i->getEstimated() );
	}

	public function testWithPrefixedEstimatedYear() {
		$i = $this->createInterval( 'Y171010000S3' );

		$this->assertSame( 3, $i->getSignificantDigit() );
		$this->assertSame( 171010000, $i->getEstimated() );
		$this->assertSame( 171000000, $i->getStartDate()->getYear() );
		$this->assertSame( 171999999, $i->getEndDate()->getYear() );
	}

	public function testSignificantDigitsAreCountedFromTheLeft() {
		$i = $this->createInterval( '1950S3' );

		$this->assertSame( 1950, $i->getStartDate()->getYear() );
		$this->assertSame( 1959, $i->getEndDate()->getYear() );
	}

	public function testYearWithOnlySignificantDigitsIsThatYear() {
		$date = $this->createExtDate( '1950S4' );

		$this->assertSame( 1950, $date->getYear() );
	}

	public function testNegativeEstimatedYearSpansTheYearsItsDigitsAllow() {
		$i = $this->createInterval( '-1950S2' );

		$this->assertSame( -1999, $i->getStartDate()->getYear() );
		$this->assertSame( -1900, $i->getEndDate()->getYear() );
		$this->assertSame( -1950, $i->getEstimated() );
	}

	public function testNegativeYearWithOnlySignificantDigitsIsThatYear() {
		$date = $this->createExtDate( '-1950S4' );

		$this->assertSame( -1950, $date->getYear() );
	}

	public function testLeadingZerosCountAsDigits() {
		$i = $this->createInterval( '0950S2' );

		$this->assertSame( 900, $i->getStartDate()->getYear() );
		$this->assertSame( 999, $i->getEndDate()->getYear() );
	}

	public function testUnspecifiedSignificantDigitSpansEveryValueItAllows() {
		$i = $this->createInterval( '19XXS3' );

		$this->assertSame( 1900, $i->getStartDate()->getYear() );
		$this->assertSame( 1999, $i->getEndDate()->getYear() );
	}

	public function testExponentialYearCountsTheDigitsOfItsValue() {
		$i = $this->createInterval( 'Y17101E4S3' );

		$this->assertSame( 171000000, $i->getStartDate()->getYear() );
		$this->assertSame( 171999999, $i->getEndDate()->getYear() );
	}

	public function testMoreSignificantDigitsThanTheYearHasIsThatYear() {
		$date = $this->createExtDate( '1950S5' );

		$this->assertSame( 1950, $date->getYear() );
	}

	public function testNegativeExponentialYearSpansTheYearsItsDigitsAllow() {
		$i = $this->createInterval( 'Y-3388E2S3' );

		$this->assertSame( -338999, $i->getStartDate()->getYear() );
		$this->assertSame( -338000, $i->getEndDate()->getYear() );
	}

	public function testPlusSignIsNotADigit() {
		$i = $this->createInterval( '+1950S2' );

		$this->assertSame( 1900, $i->getStartDate()->getYear() );
		$this->assertSame( 1999, $i->getEndDate()->getYear() );
	}

	public function testYearWithUnspecifiedDigitsAndOnlySignificantDigitsKeepsItsUnspecifiedDigits() {
		$this->assertTrue( $this->createExtDate( '19XXS4' )->getUnspecifiedDigit()->century() );
	}

	public function testZeroSignificantDigitsWrittenWithLeadingZeroIsThatYear() {
		$date = $this->createExtDate( '1950S00' );

		$this->assertSame( 1950, $date->getYear() );
	}

	public function testWithExponentialYear() {
		$i = $this->createInterval( 'Y3388E2S3' );

		$this->assertSame( 3, $i->getSignificantDigit() );
		$this->assertSame( 338800, $i->getEstimated() );
		$this->assertSame( 338000, $i->getStartDate()->getYear() );
		$this->assertSame( 338999, $i->getEndDate()->getYear() );
	}
}