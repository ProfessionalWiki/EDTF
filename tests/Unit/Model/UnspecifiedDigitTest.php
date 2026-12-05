<?php

declare( strict_types = 1 );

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

	public function testDefaultValue(): void {
		$u = new UnspecifiedDigit();
		$this->assertTrue( $u->specified( 'year' ) );
		$this->assertTrue( $u->specified( 'month' ) );
		$this->assertTrue( $u->specified( 'day' ) );
	}

	public function testSpecified(): void {
		$u = new UnspecifiedDigit( "1980" );
		$this->assertTrue( $u->specified( 'year' ) );
	}

	public function testSpecifiedThrowExceptionWithInvalidPart(): void {
		$this->expectException( InvalidArgumentException::class );
		$u = new UnspecifiedDigit();
		$u->specified( 'invalid' );
	}

	public function testUnspecified(): void {
		$u = new UnspecifiedDigit( "19XX" );
		$this->assertTrue( $u->unspecified( 'year' ) );
		$this->assertSame( 2, $u->getYear() );
	}

	public function testUnspecifiedWithNullValue(): void {
		$u = new UnspecifiedDigit( "", "XX", "" );
		$this->assertTrue( $u->unspecified() );
		$this->assertFalse( $u->unspecified( 'year' ) );
		$this->assertTrue( $u->unspecified( 'month' ) );
		$this->assertFalse( $u->unspecified( 'day' ) );

		$this->assertSame( 2, $u->getMonth() );
	}

	public function testDateWithoutXIsNotUnspecified(): void {
		$this->assertFalse( ( new UnspecifiedDigit( '1985', '04', '12' ) )->unspecified() );
	}

	#[DataProvider( 'oneUnspecifiedPartProvider' )]
	public function testDateWithXInOnePartIsUnspecified( string $year, ?string $month, ?string $day ): void {
		$this->assertTrue( ( new UnspecifiedDigit( $year, $month, $day ) )->unspecified() );
	}

	/**
	 * @return iterable<array{string, ?string, ?string}>
	 */
	public static function oneUnspecifiedPartProvider(): iterable {
		yield 'year' => [ '198X', null, null ];
		yield 'day' => [ '1985', '04', '1X' ];
	}

	public function testYearWithoutSpecifiedDigitIsFullyUnspecified(): void {
		$this->assertTrue( ( new UnspecifiedDigit( 'XXXX' ) )->fullyUnspecifiedYear() );
	}

	public function testYearWithSpecifiedDigitIsNotFullyUnspecified(): void {
		$this->assertFalse( ( new UnspecifiedDigit( '19XX' ) )->fullyUnspecifiedYear() );
	}

	public function testMissingYearIsNotFullyUnspecified(): void {
		$this->assertFalse( ( new UnspecifiedDigit() )->fullyUnspecifiedYear() );
	}

	public function testMonthWithUnspecifiedLastDigitHasOnlyItsLastDigitUnspecified(): void {
		$this->assertTrue( ( new UnspecifiedDigit( '1985', '1X' ) )->monthHasOnlyLastDigitUnspecified() );
	}

	public function testMonthWithUnspecifiedFirstDigitDoesNotHaveOnlyItsLastDigitUnspecified(): void {
		$this->assertFalse( ( new UnspecifiedDigit( '1985', 'X1' ) )->monthHasOnlyLastDigitUnspecified() );
	}

	#[DataProvider( 'qualifiedMonthProvider' )]
	public function testMonthDigitsLeaveOutTheQualifiersAroundThem( string $rawMonth ): void {
		$this->assertSame( 'X1', ( new UnspecifiedDigit( '1985', $rawMonth ) )->monthDigits() );
	}

	/**
	 * @return iterable<array{string}>
	 */
	public static function qualifiedMonthProvider(): iterable {
		yield 'qualifier before' => [ '?X1' ];
		yield 'qualifier after' => [ 'X1~' ];
	}

	public function testDateWithoutADayHasNoDayDigits(): void {
		$this->assertNull( ( new UnspecifiedDigit( '1985', '04' ) )->dayDigits() );
	}

	public function testDayWithUnspecifiedLastDigitHasOnlyItsLastDigitUnspecified(): void {
		$this->assertTrue( ( new UnspecifiedDigit( '1985', '04', '1X' ) )->dayHasOnlyLastDigitUnspecified() );
	}

	public function testDayWithUnspecifiedFirstDigitDoesNotHaveOnlyItsLastDigitUnspecified(): void {
		$this->assertFalse( ( new UnspecifiedDigit( '1985', '04', 'X1' ) )->dayHasOnlyLastDigitUnspecified() );
	}

	public function testFullyUnspecifiedDayDoesNotHaveOnlyItsLastDigitUnspecified(): void {
		$this->assertFalse( ( new UnspecifiedDigit( '1985', '04', 'XX' ) )->dayHasOnlyLastDigitUnspecified() );
	}

	public function testYearWithUnspecifiedLastDigitsHasOnlyLastDigitsUnspecified(): void {
		$this->assertTrue( ( new UnspecifiedDigit( '1XXX' ) )->yearHasOnlyLastDigitsUnspecified() );
	}

	public function testYearWithUnspecifiedDigitBeforeSpecifiedOneDoesNotHaveOnlyLastDigitsUnspecified(): void {
		$this->assertFalse( ( new UnspecifiedDigit( '1X9X' ) )->yearHasOnlyLastDigitsUnspecified() );
	}

	public function testFullyUnspecifiedYearDoesNotHaveOnlyLastDigitsUnspecified(): void {
		$this->assertFalse( ( new UnspecifiedDigit( 'XXXX' ) )->yearHasOnlyLastDigitsUnspecified() );
	}

	public function testUnspecifiedThrowExceptionWithInvalidPart(): void {
		$this->expectException( InvalidArgumentException::class );

		$u = new UnspecifiedDigit();
		$u->unspecified( 'invalid' );
	}
}
