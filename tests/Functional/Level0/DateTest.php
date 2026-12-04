<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Functional\Level0;

use EDTF\Model\ExtDate;
use EDTF\PackagePrivate\Parser\Parser;
use EDTF\Tests\Unit\FactoryTrait;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @package EDTF\Tests\Unit
 */
#[CoversClass( Parser::class )]
#[CoversClass( ExtDate::class )]
class DateTest extends TestCase {

	use FactoryTrait;

	public function testCompleteRepresentation() {
		$date = $this->createExtDate( '1985-04-12' );

		$this->assertInstanceOf( ExtDate::class, $date );
		$this->assertSame( 1985, $date->getYear() );
		$this->assertSame( 4, $date->getMonth() );
		$this->assertSame( 12, $date->getDay() );
	}

	public function testYearZeroIsKeptWhenMonthIsGiven() {
		$date = $this->createExtDate( '0000-12' );

		$this->assertSame( 0, $date->getYear() );
	}

	public function testReducedPrecisionForYearAndMonth() {
		$date = $this->createExtDate( '1985-04' );

		$this->assertInstanceOf( ExtDate::class, $date );
		$this->assertSame( 1985, $date->getYear() );
		$this->assertSame( 4, $date->getMonth() );
		$this->assertNull( $date->getDay() );
	}

	public function testReducedPrecisionForYear() {
		$date = $this->createExtDate( '1985' );

		$this->assertInstanceOf( ExtDate::class, $date );
		$this->assertSame( 1985, $date->getYear() );
		$this->assertNull( $date->getMonth() );
		$this->assertNull( $date->getDay() );
	}

	public function testErrorForNonLeapYear() {
		$this->expectException( InvalidArgumentException::class );
		$this->createExtDate( '1900-02-29' );
	}

	public function testCorrectDateForLeapYear() {
		$date = $this->createExtDate( '1904-02-29' );

		$this->assertInstanceOf( ExtDate::class, $date );
		$this->assertSame( 1904, $date->getYear() );
		$this->assertSame( 2, $date->getMonth() );
		$this->assertSame( 29, $date->getDay() );
	}
}