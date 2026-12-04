<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Functional\Level0;

use EDTF\Model\ExtDate;
use EDTF\Model\Interval;
use EDTF\Model\Season;
use EDTF\PackagePrivate\Parser\Parser;
use EDTF\Tests\Unit\FactoryTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @package EDTF\Tests\Unit
 */
#[CoversClass( Interval::class )]
#[CoversClass( Parser::class )]
class IntervalTest extends TestCase {

	use FactoryTrait;

	public function testWithYearPrecision(): void {
		$interval = $this->createInterval( '1964/2008' );

		$this->assertDateIs( '1964', $interval->getStartDate() );
		$this->assertDateIs( '2008', $interval->getEndDate() );
	}

	public function testWithMonthPrecision(): void {
		$interval = $this->createInterval( "2004-06/2006-08" );

		$this->assertDateIs( '2004-06', $interval->getStartDate() );
		$this->assertDateIs( '2006-08', $interval->getEndDate() );
	}

	public function testWithSeasonPrecision(): void {
		$interval = $this->createInterval( '2010-21/2012-26' );

		$start = $interval->getStartDate();
		$end = $interval->getEndDate();

		$this->assertInstanceOf( Season::class, $start );
		$this->assertInstanceOf( Season::class, $end );

		$this->assertSame( 2010, $start->getYear() );
		$this->assertSame( 21, $start->getSeason() );
		$this->assertSame( 2012, $end->getYear() );
		$this->assertSame( 26, $end->getSeason() );
	}

	public function testWithDayPrecision(): void {
		$interval = $this->createInterval( "2004-02-01/2005-02-08" );

		$this->assertDateIs( '2004-02-01', $interval->getStartDate() );
		$this->assertDateIs( '2005-02-08', $interval->getEndDate() );
	}

	public function testStartWithDayPrecisionAndEndWithMonthPrecision(): void {
		$interval = $this->createInterval( "2004-02-01/2005-02" );

		$this->assertDateIs( '2004-02-01', $interval->getStartDate() );
		$this->assertDateIs( '2005-02', $interval->getEndDate() );
	}

	public function testStartWithDayPrecisionAndEndWithYearPrecision(): void {
		$interval = $this->createInterval( "2004-02-01/2005" );

		$this->assertDateIs( '2004-02-01', $interval->getStartDate() );
		$this->assertDateIs( '2005', $interval->getEndDate() );
	}

	public function testStartWithYearPrecisionEndWithMonthPrecision(): void {
		$interval = $this->createInterval( "2005/2006-02" );

		$this->assertDateIs( '2005', $interval->getStartDate() );
		$this->assertDateIs( '2006-02', $interval->getEndDate() );
	}

	private function assertDateIs( string $iso8601, ExtDate|Season $date ): void {
		$this->assertInstanceOf( ExtDate::class, $date );
		$this->assertSame( $iso8601, $date->iso8601() );
	}
}
