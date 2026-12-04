<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Functional\Level1;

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
#[CoversClass( Parser::class )]
#[CoversClass( Interval::class )]
class ExtendedIntervalTest extends TestCase {

	use FactoryTrait;

	public function testOpenEndTimeWithDayPrecision(): void {
		$interval = $this->createInterval( "1985-04-12/.." );

		$this->assertDateIs( '1985-04-12', $interval->getStartDate() );

		$this->assertTrue( $interval->isOpenInterval() );
	}

	public function testOpenEndTimeWithMonthPrecision(): void {
		$interval = $this->createInterval( "1985-04/.." );

		$this->assertDateIs( '1985-04', $interval->getStartDate() );

		$this->assertTrue( $interval->isOpenInterval() );
	}

	public function testOpenEndTimeWithYearPrecision(): void {
		$interval = $this->createInterval( "1985/.." );

		$this->assertDateIs( '1985', $interval->getStartDate() );

		$this->assertTrue( $interval->isOpenInterval() );
	}

	public function testOpenStartTimeDayPrecision(): void {
		$interval = $this->createInterval( "../1985-04-12" );

		$this->assertTrue( $interval->isOpenInterval() );
		$this->assertDateIs( '1985-04-12', $interval->getEndDate() );
	}

	public function testOpenStartTimeMonthPrecision(): void {
		$interval = $this->createInterval( "../1985-04" );

		$this->assertDateIs( '1985-04', $interval->getEndDate() );
	}

	public function testOpenStartTimeYearPrecision(): void {
		$interval = $this->createInterval( "../1985" );

		$this->assertDateIs( '1985', $interval->getEndDate() );
	}

	public function testStartWithDayPrecisionAndEndWithUnknown(): void {
		$interval = $this->createInterval( "1985-05-12/" );
		$this->assertTrue( $interval->isUnknownInterval() );
	}

	public function testStartWithMonthPrecisionEndWithUnknown(): void {
		$interval = $this->createInterval( "1985-05/" );
		$this->assertTrue( $interval->isUnknownInterval() );
	}

	public function testStartWithYearPrecisionEndWithUnknown(): void {
		$interval = $this->createInterval( "1985/" );
		$this->assertTrue( $interval->isUnknownInterval() );
	}

	public function testWithUnknownStartAndEndWithDayPrecision(): void {
		$interval = $this->createInterval( "/1985-04-12" );
		$this->assertTrue( $interval->isUnknownInterval() );
	}

	private function assertDateIs( string $iso8601, ExtDate|Season $date ): void {
		$this->assertInstanceOf( ExtDate::class, $date );
		$this->assertSame( $iso8601, $date->iso8601() );
	}
}
