<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Functional\Level2;

use EDTF\Model\ExtDate;
use EDTF\Model\Interval;
use EDTF\PackagePrivate\Parser\Parser;
use EDTF\Tests\Unit\FactoryTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @package EDTF\Tests\Functional
 */
#[CoversClass( Interval::class )]
#[CoversClass( Parser::class )]
class IntervalTest extends TestCase {

	use FactoryTrait;

	public function testApproximatelyInStartAndEnd(): void {
		$i = $this->createInterval( '2004-06-~01/2004-06-~20' );
		$start = $i->getStartDate();
		$end = $i->getEndDate();

		$this->assertInstanceOf( ExtDate::class, $start );
		$this->assertInstanceOf( ExtDate::class, $end );

		$this->assertTrue( $start->isApproximate() );
		$this->assertTrue( $end->isApproximate() );
		$this->assertTrue( $start->getQualification()->dayIsApproximate() );
		$this->assertTrue( $end->getQualification()->dayIsApproximate() );
	}

	public function testUsingUnspecifiedPart(): void {
		$i = $this->createInterval( '2004-06-XX/2004-07-03' );
		$start = $i->getStartDate();
		$end = $i->getEndDate();

		$this->assertInstanceOf( ExtDate::class, $start );
		$this->assertInstanceOf( ExtDate::class, $end );

		$this->assertTrue( $start->unspecified() );
		$this->assertFalse( $end->unspecified() );
		$this->assertTrue( $start->unspecified( 'day' ) );
		$this->assertNull( $start->getDay() );
	}
}