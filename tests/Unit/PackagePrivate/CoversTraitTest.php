<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate;

use EDTF\Model\ExtDate;
use EDTF\Model\Interval;
use EDTF\Model\IntervalSide;
use EDTF\Model\Set;
use EDTF\Model\SetElement\OpenSetElement;
use EDTF\PackagePrivate\CoversTrait as EdtfCoversTrait;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\TestCase;

/**
 * @package EDTF\Tests\Unit\Contracts
 */
#[CoversTrait( EdtfCoversTrait::class )]
class CoversTraitTest extends TestCase {

	public function testCoversYearAgainstYear(): void {
		$edtf = new ExtDate( 1987 );
		$this->assertTrue( $edtf->covers( new ExtDate( 1987 ) ) );
		$this->assertFalse( $edtf->covers( new ExtDate( 1986 ) ) );
	}

	public function testCoversYearAgainstYearAndMonth(): void {
		$edtf = new ExtDate( 1987 );
		$this->assertTrue( $edtf->covers( new ExtDate( 1987, 2 ) ) );
		$this->assertFalse( $edtf->covers( new ExtDate( 1986, 4 ) ) );
	}

	public function testCoversYearAgainstFullDate(): void {
		$edtf = new ExtDate( 1987 );
		$this->assertTrue( $edtf->covers( new ExtDate( 1987, 2, 1 ) ) );
		$this->assertTrue( $edtf->covers( new ExtDate( 1987, 1, 1 ) ) );
		$this->assertTrue( $edtf->covers( new ExtDate( 1987, 11, 30 ) ) );
		$this->assertTrue( $edtf->covers( new ExtDate( 1987, 12, 31 ) ) );
		$this->assertFalse( $edtf->covers( new ExtDate( 1986, 2, 1 ) ) );
	}

	public function testCoversYearAndMonthAgainstYearAndMonth(): void {
		$edtf = new ExtDate( 1987, 1 );
		$this->assertTrue( $edtf->covers( new ExtDate( 1987, 1 ) ) );
		$this->assertFalse( $edtf->covers( new ExtDate( 1987, 2 ) ) );
	}

	public function testCoversYearAndMonthAgainstFullDate(): void {
		$edtf = new ExtDate( 1987, 1 );
		$this->assertTrue( $edtf->covers( new ExtDate( 1987, 1, 25 ) ) );
		$this->assertTrue( $edtf->covers( new ExtDate( 1987, 1, 1 ) ) );
		$this->assertTrue( $edtf->covers( new ExtDate( 1987, 1, 31 ) ) );
		$this->assertFalse( $edtf->covers( new ExtDate( 1987, 2, 1 ) ) );
	}

	public function testCoversFullDateAgainstFullDate(): void {
		$edtf = new ExtDate( 1987, 10, 12 );
		$this->assertTrue( $edtf->covers( new ExtDate( 1987, 10, 12 ) ) );
		$this->assertFalse( $edtf->covers( new ExtDate( 1987, 10, 13 ) ) );
	}

	public function testIntervalWithOpenStartCoversDatesUpToItsEnd(): void {
		$edtf = $this->intervalUntil( 1987 );
		$this->assertTrue( $edtf->covers( new ExtDate( 1500 ) ) );
		$this->assertFalse( $edtf->covers( new ExtDate( 1988 ) ) );
	}

	public function testYearCoversIntervalWithOpenStartThatEndsInIt(): void {
		$edtf = new ExtDate( 1987 );
		$this->assertTrue( $edtf->covers( $this->intervalUntil( 1987 ) ) );
		$this->assertFalse( $edtf->covers( $this->intervalUntil( 1986 ) ) );
	}

	private function intervalUntil( int $year ): Interval {
		return new Interval( IntervalSide::newOpenInterval(), IntervalSide::newFromDate( new ExtDate( $year ) ) );
	}

	public function testIntervalWithOpenEndCoversDatesFromItsStart(): void {
		$edtf = $this->intervalFrom( 1987 );
		$this->assertTrue( $edtf->covers( new ExtDate( 2500 ) ) );
		$this->assertFalse( $edtf->covers( new ExtDate( 1986 ) ) );
	}

	public function testYearCoversIntervalWithOpenEndThatStartsInIt(): void {
		$edtf = new ExtDate( 1987 );
		$this->assertTrue( $edtf->covers( $this->intervalFrom( 1987 ) ) );
		$this->assertFalse( $edtf->covers( $this->intervalFrom( 1988 ) ) );
	}

	private function intervalFrom( int $year ): Interval {
		return new Interval( IntervalSide::newFromDate( new ExtDate( $year ) ), IntervalSide::newOpenInterval() );
	}

	public function testSetWithOpenStartCoversDatesUpToItsLastYear(): void {
		$edtf = Set::newOneMemberSet( [ new OpenSetElement( new ExtDate( 1960 ), false ) ] );
		$this->assertTrue( $edtf->covers( new ExtDate( 1500 ) ) );
		$this->assertFalse( $edtf->covers( new ExtDate( 1961 ) ) );
	}

	public function testSetWithOpenEndCoversDatesFromItsFirstYear(): void {
		$edtf = Set::newOneMemberSet( [ new OpenSetElement( new ExtDate( 2020 ), true ) ] );
		$this->assertTrue( $edtf->covers( new ExtDate( 2500 ) ) );
		$this->assertFalse( $edtf->covers( new ExtDate( 2019 ) ) );
	}
}