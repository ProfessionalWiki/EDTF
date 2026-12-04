<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Functional\Level0;

use EDTF\Model\ExtDateTime;
use EDTF\PackagePrivate\Parser\Parser;
use EDTF\Tests\Unit\FactoryTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @package EDTF\Tests\Unit
 */
#[CoversClass( Parser::class )]
#[CoversClass( ExtDateTime::class )]
class DateTimeTest extends TestCase {

	use FactoryTrait;

	public function testCompleteRepresentationsForDateAndLocalTime(): void {
		$t = $this->createExtDateTime( '1985-04-12T23:20:30' );

		$this->assertSame( 1985, $t->getYear() );
		$this->assertSame( 4, $t->getMonth() );
		$this->assertSame( 12, $t->getDay() );
		$this->assertSame( 23, $t->getHour() );
		$this->assertSame( 20, $t->getMinute() );
		$this->assertSame( 30, $t->getSecond() );
		$this->assertNull( $t->getTzSign() );
		$this->assertNull( $t->getTzHour() );
	}

	public function testCompleteRepresentationsForDateAndUtcTime(): void {
		$t = $this->createExtDateTime( '1985-04-12T23:20:30Z' );

		$this->assertSame( 1985, $t->getYear() );
		$this->assertSame( 4, $t->getMonth() );
		$this->assertSame( 12, $t->getDay() );
		$this->assertSame( 23, $t->getHour() );
		$this->assertSame( 20, $t->getMinute() );
		$this->assertSame( 30, $t->getSecond() );
		$this->assertSame( "Z", $t->getTzSign() );
	}

	public function testWithTimeShiftInHoursOnly(): void {
		$t = $this->createExtDateTime( '1985-04-12T23:20:30-04' );

		$this->assertSame( 1985, $t->getYear() );
		$this->assertSame( 4, $t->getMonth() );
		$this->assertSame( 12, $t->getDay() );
		$this->assertSame( 23, $t->getHour() );
		$this->assertSame( 20, $t->getMinute() );
		$this->assertSame( 30, $t->getSecond() );
		$this->assertSame( "-", $t->getTzSign() );
		$this->assertSame( 4, $t->getTzHour() );
		$this->assertNull( $t->getTzMinute() );

		// timezone offset = 4 hour * 60 minutes
		$this->assertSame( -240, $t->getTimezoneOffset() );
	}

	public function testWithTimeShiftInHoursAndMinutes(): void {
		$t = $this->createExtDateTime( '1985-04-12T23:20:30+04:30' );

		$this->assertSame( 1985, $t->getYear() );
		$this->assertSame( 4, $t->getMonth() );
		$this->assertSame( 12, $t->getDay() );
		$this->assertSame( 23, $t->getHour() );
		$this->assertSame( 20, $t->getMinute() );
		$this->assertSame( 30, $t->getSecond() );
		$this->assertSame( "+", $t->getTzSign() );
		$this->assertSame( 4, $t->getTzHour() );
		$this->assertSame( 30, $t->getTzMinute() );

		// timezone offset = (4 hour * 60 minutes) + 30 minute
		$this->assertSame( 270, $t->getTimezoneOffset() );
	}
}