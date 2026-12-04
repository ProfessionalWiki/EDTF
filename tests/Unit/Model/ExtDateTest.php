<?php

namespace EDTF\Tests\Unit\Model;

use EDTF\Model\ExtDate;
use EDTF\Model\Qualification;
use EDTF\Model\UnspecifiedDigit;
use EDTF\Tests\Unit\FactoryTrait;
use EDTF\Tests\UtcTimestamp;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @package EDTF\Tests\Unit
 */
#[CoversClass( ExtDate::class )]
class ExtDateTest extends TestCase {

	use FactoryTrait;

	public function testCreate(): void {
		$q = $this->createMock( Qualification::class );
		$u = $this->createMock( UnspecifiedDigit::class );

		$d = new ExtDate( 2010, 10, 1, $q, $u );

		$this->assertSame( 2010, $d->getYear() );
		$this->assertSame( 10, $d->getMonth() );
		$this->assertSame( 1, $d->getDay() );
		$this->assertSame( $q, $d->getQualification() );
		$this->assertSame( $u, $d->getUnspecifiedDigit() );
	}

	#[DataProvider( 'minDataProvider' )]
	public function testGetMin( ExtDate $extDate, int $expectedMin ): void {
		$this->assertSame( $expectedMin, $extDate->getMin() );
	}

	#[DataProvider( 'maxDataProvider' )]
	public function testGetMax( ExtDate $extDate, int $expectedMax ): void {
		$this->assertSame( $expectedMax, $extDate->getMax() );
	}

	public function testBoundsAreInUtcWhateverTheDefaultTimeZone(): void {
		$date = new ExtDate( 1985, 4, 12 );
		$originalTimeZone = date_default_timezone_get();
		date_default_timezone_set( 'Europe/Berlin' );

		try {
			$bounds = [ $date->getMin(), $date->getMax() ];
		} finally {
			date_default_timezone_set( $originalTimeZone );
		}

		$this->assertSame( [ UtcTimestamp::of( '1985-04-12' ), UtcTimestamp::of( '1985-04-12T23:59:59' ) ], $bounds );
	}

	#[DataProvider( 'monthOutOfRangeProvider' )]
	public function testMonthOutsideOneToTwelveIsRejected( int $month ): void {
		$this->expectException( InvalidArgumentException::class );

		new ExtDate( 1985, $month );
	}

	public static function monthOutOfRangeProvider(): iterable {
		yield 'zero' => [ 0 ];
		yield 'thirteen' => [ 13 ];
	}

	#[DataProvider( 'dayOutOfRangeProvider' )]
	public function testDayOutsideOneToThirtyOneIsRejected( int $day ): void {
		$this->expectException( InvalidArgumentException::class );

		new ExtDate( 1985, 6, $day );
	}

	public static function dayOutOfRangeProvider(): iterable {
		yield 'zero' => [ 0 ];
		yield 'thirty-two' => [ 32 ];
	}

	public function testShouldProvideUncertainInfo(): void {
		$q = new Qualification( Qualification::UNCERTAIN, Qualification::UNDEFINED, Qualification::UNDEFINED );
		$d = new ExtDate( null, null, null, $q );

		$this->assertTrue( $d->isUncertain() );
		$this->assertTrue( $d->uncertain() );

		$this->assertTrue( $d->getQualification()->yearIsUncertain() );
		$this->assertFalse( $d->getQualification()->monthIsUncertain() );
		$this->assertFalse( $d->getQualification()->dayIsUncertain() );
	}

	public function testShouldProvideApproximateInfo(): void {
		$q = new Qualification( Qualification::UNDEFINED, Qualification::APPROXIMATE, Qualification::UNDEFINED );
		$d = new ExtDate( null, null, null, $q );

		$this->assertTrue( $d->isApproximate() );
		$this->assertTrue( $d->approximate() );

		$this->assertFalse( $d->getQualification()->yearIsApproximate() );
		$this->assertTrue( $d->getQualification()->monthIsApproximate() );
		$this->assertFalse( $d->getQualification()->dayIsApproximate() );
	}

	public function testShouldProvideUncertainAndApproximateInfo(): void {
		$q = new Qualification(
			Qualification::UNDEFINED,
			Qualification::UNDEFINED,
			Qualification::UNCERTAIN_AND_APPROXIMATE
		);
		$d = new ExtDate( null, null, null, $q );

		$this->assertTrue( $d->isUncertain() );
		$this->assertTrue( $d->isApproximate() );
		$this->assertFalse( $d->getQualification()->yearIsUncertain() );
		$this->assertFalse( $d->getQualification()->monthIsUncertain() );
		$this->assertTrue( $d->getQualification()->dayIsUncertain() );
		$this->assertTrue( $d->getQualification()->dayIsApproximate() );
	}

	public function testNegativeYear(): void {
		$date = $this->createExtDate( '-0999' );

		$this->assertInstanceOf( ExtDate::class, $date );
		$this->assertSame( -999, $date->getYear() );
		$this->assertNull( $date->getMonth() );
		$this->assertNull( $date->getDay() );
	}

	public function testWithZeroYear(): void {
		$date = $this->createExtDate( '0000' );

		$this->assertInstanceOf( ExtDate::class, $date );
		$this->assertSame( 0, $date->getYear() );
		$this->assertNull( $date->getMonth() );
		$this->assertNull( $date->getDay() );
	}

	#[DataProvider( 'datePrecisionProvider' )]
	public function testPrecision( ExtDate $edtf, ?int $expectedPrecisionInt, string $expectedPrecisionString ): void {
		$this->assertEquals( $expectedPrecisionInt, $edtf->precision() );
		$this->assertEquals( $expectedPrecisionString, $edtf->precisionAsString() );
	}

	#[DataProvider( 'isoDateProvider' )]
	public function testIsoDate( ExtDate $edtf, string $expectedIsoString ): void {
		$this->assertSame( $expectedIsoString, $edtf->iso8601() );
	}

	public static function datePrecisionProvider(): array {
		return [
			[ new ExtDate( 2000 ), ExtDate::PRECISION_YEAR, 'year' ],
			[ new ExtDate( 2001, 02 ), ExtDate::PRECISION_MONTH, 'month' ],
			[ new ExtDate( 2001, 2, 24 ), ExtDate::PRECISION_DAY, 'day' ],
			[ new ExtDate(), ExtDate::PRECISION_YEAR, 'year' ],
		];
	}

	public static function minDataProvider(): array {
		return [
			[
				new ExtDate( 1987, 10, 1 ),
				UtcTimestamp::of( '1987-10-01' )
			],
			[
				new ExtDate( 1987 ),
				UtcTimestamp::of( '1987-01-01' )
			],
			[
				new ExtDate( 1987, 12 ),
				UtcTimestamp::of( '1987-12-01' )
			]
		];
	}

	public static function maxDataProvider(): array {
		return [
			[
				new ExtDate( 1987, 10, 1 ),
				UtcTimestamp::of( '1987-10-01T23:59:59' )
			],
			[
				new ExtDate( 1988 ),
				UtcTimestamp::of( '1988-12-31T23:59:59' )
			],
			[
				new ExtDate( 1987, 2 ),
				UtcTimestamp::of( '1987-02-28T23:59:59' )
			]
		];
	}

	public static function isoDateProvider(): array {
		return [
			[
				new ExtDate( 1987 ),
				'1987'
			],
			[
				new ExtDate( 1987, 10 ),
				'1987-10'
			],
			[
				new ExtDate( 1987, 10, 1 ),
				'1987-10-01'
			],
			[
				new ExtDate(
					1987, 10, 1,
					new Qualification(
						Qualification::UNDEFINED,
						Qualification::APPROXIMATE,
						Qualification::UNDEFINED
					)
				),
				'1987-10-01'
			],
			[
				new ExtDate( 985, 4, 12 ),
				'0985-04-12'
			],
			[
				new ExtDate( 0 ),
				'0000'
			],
			[
				new ExtDate( -45 ),
				'-0045'
			],
			[
				new ExtDate( null, 12 ),
				''
			],
			[
				new ExtDate( null, null, null, null, new UnspecifiedDigit( 'XXXX' ) ),
				''
			],
		];
	}

	#[DataProvider( 'uniformQualificationProvider' )]
	public function testIsUniformlyQualified( ExtDate $date ): void {
		$this->assertTrue( $date->isUniformlyQualified() );
	}

	public static function uniformQualificationProvider(): iterable {
		yield [
			new ExtDate( 1987, 10, 1 )
		];

		yield [
			new ExtDate(
				1987, 10, 1,
				new Qualification( Qualification::UNCERTAIN, Qualification::UNCERTAIN, Qualification::UNCERTAIN )
			)
		];

		yield [
			new ExtDate(
				1987, 10, null,
				new Qualification( Qualification::UNCERTAIN, Qualification::UNCERTAIN, Qualification::UNDEFINED )
			)
		];

		yield [
			new ExtDate(
				1987, null, null,
				new Qualification( Qualification::UNCERTAIN, Qualification::UNDEFINED, Qualification::UNDEFINED )
			)
		];

		yield [
			new ExtDate(
				1987, null, null,
				new Qualification( Qualification::UNDEFINED, Qualification::UNDEFINED, Qualification::UNDEFINED )
			)
		];
	}

	#[DataProvider( 'mixedQualificationProvider' )]
	public function testIsNotUniformlyQualified( ExtDate $date ): void {
		$this->assertFalse( $date->isUniformlyQualified() );
	}

	public static function mixedQualificationProvider(): iterable {
		yield [
			new ExtDate(
				1987, 10, 1,
				new Qualification( Qualification::APPROXIMATE, Qualification::UNCERTAIN, Qualification::UNCERTAIN )
			)
		];

		yield [
			new ExtDate(
				1987, 10, 1,
				new Qualification( Qualification::UNCERTAIN, Qualification::APPROXIMATE, Qualification::UNCERTAIN )
			)
		];

		yield [
			new ExtDate(
				1987, 10, 1,
				new Qualification( Qualification::UNCERTAIN, Qualification::UNCERTAIN, Qualification::APPROXIMATE )
			)
		];

		yield [
			new ExtDate(
				1987, 10, 1,
				new Qualification( Qualification::UNCERTAIN_AND_APPROXIMATE, Qualification::UNCERTAIN, Qualification::UNCERTAIN )
			)
		];

		yield [
			new ExtDate(
				1987, 10, 1,
				new Qualification( Qualification::UNDEFINED, Qualification::UNCERTAIN, Qualification::UNCERTAIN )
			)
		];

		yield [
			new ExtDate(
				1987, 10, 1,
				new Qualification( Qualification::UNCERTAIN, Qualification::UNCERTAIN, Qualification::UNDEFINED )
			)
		];

		yield [
			new ExtDate(
				1987, 10, null,
				new Qualification( Qualification::UNCERTAIN, Qualification::UNDEFINED, Qualification::UNDEFINED )
			)
		];

		yield [
			new ExtDate(
				1987, 10, null,
				new Qualification( Qualification::UNCERTAIN, Qualification::UNCERTAIN_AND_APPROXIMATE, Qualification::UNDEFINED )
			)
		];
	}

}
