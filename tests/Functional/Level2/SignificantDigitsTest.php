<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Functional\Level2;

use EDTF\Model\Interval;
use EDTF\PackagePrivate\Parser\Parser;
use EDTF\Tests\Unit\FactoryTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @package EDTF\Tests\Functional
 */
#[CoversClass( Parser::class )]
#[CoversClass( Interval::class )]
class SignificantDigitsTest extends TestCase {

	use FactoryTrait;

	public function testWithEstimatedYear(): void {
		$i = $this->createInterval( '1950S2' );

		$this->assertSame( 1900, $i->getStartDate()->getYear() );
		$this->assertSame( 1999, $i->getEndDate()->getYear() );
		$this->assertSame( 2, $i->getSignificantDigit() );
		$this->assertSame( 1950, $i->getEstimated() );
	}

	public function testWithPrefixedEstimatedYear(): void {
		$i = $this->createInterval( 'Y171010000S3' );

		$this->assertSame( 3, $i->getSignificantDigit() );
		$this->assertSame( 171010000, $i->getEstimated() );
		$this->assertSame( 171000000, $i->getStartDate()->getYear() );
		$this->assertSame( 171999999, $i->getEndDate()->getYear() );
	}

	public function testSignificantDigitsAreCountedFromTheLeft(): void {
		$i = $this->createInterval( '1950S3' );

		$this->assertSame( 1950, $i->getStartDate()->getYear() );
		$this->assertSame( 1959, $i->getEndDate()->getYear() );
	}

	public function testYearWithOnlySignificantDigitsIsThatYear(): void {
		$date = $this->createExtDate( '1950S4' );

		$this->assertSame( 1950, $date->getYear() );
	}

	public function testNegativeEstimatedYearSpansTheYearsItsDigitsAllow(): void {
		$i = $this->createInterval( '-1950S2' );

		$this->assertSame( -1999, $i->getStartDate()->getYear() );
		$this->assertSame( -1900, $i->getEndDate()->getYear() );
		$this->assertSame( -1950, $i->getEstimated() );
	}

	public function testNegativeYearWithOnlySignificantDigitsIsThatYear(): void {
		$date = $this->createExtDate( '-1950S4' );

		$this->assertSame( -1950, $date->getYear() );
	}

	public function testLeadingZerosCountAsDigits(): void {
		$i = $this->createInterval( '0950S2' );

		$this->assertSame( 900, $i->getStartDate()->getYear() );
		$this->assertSame( 999, $i->getEndDate()->getYear() );
	}

	public function testExponentialYearCountsTheDigitsOfItsValue(): void {
		$i = $this->createInterval( 'Y17101E4S3' );

		$this->assertSame( 171000000, $i->getStartDate()->getYear() );
		$this->assertSame( 171999999, $i->getEndDate()->getYear() );
	}

	public function testNegativeExponentialYearSpansTheYearsItsDigitsAllow(): void {
		$i = $this->createInterval( 'Y-3388E2S3' );

		$this->assertSame( -338999, $i->getStartDate()->getYear() );
		$this->assertSame( -338000, $i->getEndDate()->getYear() );
	}

	public function testWithExponentialYear(): void {
		$i = $this->createInterval( 'Y3388E2S3' );

		$this->assertSame( 3, $i->getSignificantDigit() );
		$this->assertSame( 338800, $i->getEstimated() );
		$this->assertSame( 338000, $i->getStartDate()->getYear() );
		$this->assertSame( 338999, $i->getEndDate()->getYear() );
	}
}