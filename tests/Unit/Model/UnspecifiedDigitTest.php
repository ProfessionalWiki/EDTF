<?php

namespace EDTF\Tests\Unit\Model;

use EDTF\Model\UnspecifiedDigit;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @package EDTF\Tests\Unit
 */
#[CoversClass( UnspecifiedDigit::class )]
class UnspecifiedDigitTest extends TestCase {

	public function testDefaultValue() {
		$u = new UnspecifiedDigit();
		$this->assertTrue( $u->specified( 'year' ) );
		$this->assertTrue( $u->specified( 'month' ) );
		$this->assertTrue( $u->specified( 'day' ) );
	}

	public function testSpecified() {
		$u = new UnspecifiedDigit( "1980" );
		$this->assertTrue( $u->specified( 'year' ) );
	}

	public function testSpecifiedThrowExceptionWithInvalidPart() {
		$this->expectException( InvalidArgumentException::class );
		$u = new UnspecifiedDigit();
		$u->specified( 'invalid' );
	}

	public function testUnspecified() {
		$u = new UnspecifiedDigit( "19XX" );
		$this->assertTrue( $u->unspecified( 'year' ) );
		$this->assertSame( 2, $u->getYear() );
	}

	public function testUnspecifiedWithNullValue() {
		$u = new UnspecifiedDigit( "", "XX", "" );
		$this->assertTrue( $u->unspecified() );
		$this->assertFalse( $u->unspecified( 'year' ) );
		$this->assertTrue( $u->unspecified( 'month' ) );
		$this->assertFalse( $u->unspecified( 'day' ) );

		$this->assertSame( 2, $u->getMonth() );
	}

	public function testYearWithoutSpecifiedDigitIsFullyUnspecified() {
		$this->assertTrue( ( new UnspecifiedDigit( 'XXXX' ) )->fullyUnspecifiedYear() );
	}

	public function testYearWithSpecifiedDigitIsNotFullyUnspecified() {
		$this->assertFalse( ( new UnspecifiedDigit( '19XX' ) )->fullyUnspecifiedYear() );
	}

	public function testMissingYearIsNotFullyUnspecified() {
		$this->assertFalse( ( new UnspecifiedDigit() )->fullyUnspecifiedYear() );
	}

	public function testMonthWithUnspecifiedLastDigitHasOnlyItsLastDigitUnspecified() {
		$this->assertTrue( ( new UnspecifiedDigit( '1985', '1X' ) )->monthHasOnlyLastDigitUnspecified() );
	}

	public function testMonthWithUnspecifiedFirstDigitDoesNotHaveOnlyItsLastDigitUnspecified() {
		$this->assertFalse( ( new UnspecifiedDigit( '1985', 'X1' ) )->monthHasOnlyLastDigitUnspecified() );
	}

	#[DataProvider( 'qualifiedMonthProvider' )]
	public function testMonthDigitsLeaveOutTheQualifiersAroundThem( string $rawMonth ) {
		$this->assertSame( 'X1', ( new UnspecifiedDigit( '1985', $rawMonth ) )->monthDigits() );
	}

	public static function qualifiedMonthProvider(): iterable {
		yield 'qualifier before' => [ '?X1' ];
		yield 'qualifier after' => [ 'X1~' ];
	}

	public function testDateWithoutADayHasNoDayDigits() {
		$this->assertNull( ( new UnspecifiedDigit( '1985', '04' ) )->dayDigits() );
	}

	public function testFullyUnspecifiedDayDoesNotHaveOnlyItsLastDigitUnspecified() {
		$this->assertFalse( ( new UnspecifiedDigit( '1985', '04', 'XX' ) )->dayHasOnlyLastDigitUnspecified() );
	}

	public function testYearWithUnspecifiedLastDigitsHasOnlyLastDigitsUnspecified() {
		$this->assertTrue( ( new UnspecifiedDigit( '1XXX' ) )->yearHasOnlyLastDigitsUnspecified() );
	}

	public function testYearWithUnspecifiedDigitBeforeSpecifiedOneDoesNotHaveOnlyLastDigitsUnspecified() {
		$this->assertFalse( ( new UnspecifiedDigit( '1X9X' ) )->yearHasOnlyLastDigitsUnspecified() );
	}

	public function testFullyUnspecifiedYearDoesNotHaveOnlyLastDigitsUnspecified() {
		$this->assertFalse( ( new UnspecifiedDigit( 'XXXX' ) )->yearHasOnlyLastDigitsUnspecified() );
	}

	public function testUnspecifiedThrowExceptionWithInvalidPart() {
		$this->expectException( InvalidArgumentException::class );

		$u = new UnspecifiedDigit();
		$u->unspecified( 'invalid' );
	}
}
