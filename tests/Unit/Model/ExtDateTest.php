<?php

declare( strict_types = 1 );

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

	#[DataProvider( 'boundsProvider' )]
	public function testDateWithoutUnspecifiedDigitsSpansItsDays( ExtDate $date, string $firstDay, string $lastDay ): void {
		$this->assertSpansDays( $firstDay, $lastDay, $date );
	}

	/**
	 * @return iterable<array{ExtDate, string, string}>
	 */
	public static function boundsProvider(): iterable {
		yield 'day' => [ new ExtDate( 1985, 4, 12 ), '1985-04-12', '1985-04-12' ];
		yield 'month of 30 days' => [ new ExtDate( 1985, 4 ), '1985-04-01', '1985-04-30' ];
		yield 'year' => [ new ExtDate( 1985 ), '1985-01-01', '1985-12-31' ];
		yield 'February of a common year' => [ new ExtDate( 1900, 2 ), '1900-02-01', '1900-02-28' ];
		yield 'February of a leap year' => [ new ExtDate( 2000, 2 ), '2000-02-01', '2000-02-29' ];
		yield 'leap day' => [ new ExtDate( 2000, 2, 29 ), '2000-02-29', '2000-02-29' ];
		yield 'day of an unknown month' => [ new ExtDate( 2001, null, 31 ), '2001-01-31', '2001-12-31' ];
		yield 'month without a year, as XXXX-12' => [ new ExtDate( null, 12 ), '0000-12-01', '9999-12-31' ];
		yield 'year 0' => [ new ExtDate( 0 ), '0000-01-01', '0000-12-31' ];
		yield 'negative year' => [ new ExtDate( -45 ), '-0045-01-01', '-0045-12-31' ];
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

	/**
	 * @return iterable<array{int}>
	 */
	public static function monthOutOfRangeProvider(): iterable {
		yield 'zero' => [ 0 ];
		yield 'thirteen' => [ 13 ];
	}

	#[DataProvider( 'dayOutOfRangeProvider' )]
	public function testDayOutsideOneToThirtyOneIsRejected( int $day ): void {
		$this->expectException( InvalidArgumentException::class );

		new ExtDate( 1985, 6, $day );
	}

	/**
	 * @return iterable<array{int}>
	 */
	public static function dayOutOfRangeProvider(): iterable {
		yield 'zero' => [ 0 ];
		yield 'thirty-two' => [ 32 ];
	}

	#[DataProvider( 'dayAfterTheEndOfItsMonthProvider' )]
	public function testDayAfterTheEndOfItsMonthIsRejected( int $year, int $month, int $day ): void {
		$this->expectException( InvalidArgumentException::class );

		new ExtDate( $year, $month, $day );
	}

	/**
	 * @return iterable<array{int, int, int}>
	 */
	public static function dayAfterTheEndOfItsMonthProvider(): iterable {
		yield '31 April' => [ 2001, 4, 31 ];
		yield '29 February of a common year' => [ 2001, 2, 29 ];
		yield '29 February of a century year that is not a leap year' => [ 1900, 2, 29 ];
	}

	#[DataProvider( 'dayInNoYearTheDigitsAllowProvider' )]
	public function testFebruaryDayInNoYearTheUnspecifiedDigitsAllowIsRejected(
		int $year,
		string $yearDigits,
		int $day
	): void {
		$unspecifiedDigit = new UnspecifiedDigit( $yearDigits, '02', (string)$day );

		$this->expectException( InvalidArgumentException::class );

		new ExtDate( $year, 2, $day, null, $unspecifiedDigit );
	}

	/**
	 * @return iterable<array{int, string, int}>
	 */
	public static function dayInNoYearTheDigitsAllowProvider(): iterable {
		yield '29th, in years that are none of them leap years' => [ 1901, '19X1', 29 ];
		yield '30th, in years that include a leap year' => [ 2000, '200X', 30 ];
	}

	public function testDayInAnotherMonthTheUnspecifiedDigitsAllowIsAccepted(): void {
		$date = new ExtDate( 2001, 2, 29, null, new UnspecifiedDigit( '2001', 'X2', '29' ) );

		$this->assertSpansDays( '2001-12-29', '2001-12-29', $date );
	}

	public function testLeapDayInALaterYearTheUnspecifiedDigitsAllowIsAccepted(): void {
		$date = new ExtDate( 1990, 2, 29, null, new UnspecifiedDigit( '199X', '02', '29' ) );

		$this->assertSpansDays( '1992-02-29', '1996-02-29', $date );
	}

	public function testLeapDayWithoutAYearSpansTheLeapDaysOfEveryFourDigitYear(): void {
		$this->assertSpansDays( '0000-02-29', '9996-02-29', new ExtDate( null, 2, 29 ) );
	}

	public function testDayAfterThe28thOfAnUnspecifiedMonthAndYearIsAccepted(): void {
		$date = new ExtDate( null, null, 30, null, new UnspecifiedDigit( 'XXXX', 'XX', '3X' ) );

		$this->assertSpansDays( '0000-01-30', '9999-12-31', $date );
	}

	private function assertSpansDays( string $firstDay, string $lastDay, ExtDate $date ): void {
		$this->assertSame(
			[ UtcTimestamp::of( $firstDay ), UtcTimestamp::of( $lastDay . 'T23:59:59' ) ],
			[ $date->getMin(), $date->getMax() ]
		);
	}

	public function testDateWhoseUnspecifiedDigitsContradictItsNumbersStaysInItsYear(): void {
		$date = new ExtDate( 2001, 2, null, null, new UnspecifiedDigit( '2001', '02', '3X' ) );

		$this->assertGreaterThanOrEqual( UtcTimestamp::of( '2001-01-01' ), $date->getMin() );
		$this->assertLessThanOrEqual( UtcTimestamp::of( '2001-12-31T23:59:59' ), $date->getMax() );
	}

	public function testEarliestAcceptedYearIsAccepted(): void {
		$this->assertSame( -PHP_INT_MAX, ( new ExtDate( -PHP_INT_MAX ) )->getYear() );
	}

	public function testYearBeforeTheEarliestAcceptedYearIsRejected(): void {
		$this->expectException( InvalidArgumentException::class );

		new ExtDate( PHP_INT_MIN );
	}

	public function testShouldProvideUncertainInfo(): void {
		$q = new Qualification( Qualification::UNCERTAIN, Qualification::UNDEFINED, Qualification::UNDEFINED );
		$d = new ExtDate( null, null, null, $q );

		$this->assertTrue( $d->isUncertain() );

		$this->assertTrue( $d->getQualification()->yearIsUncertain() );
		$this->assertFalse( $d->getQualification()->monthIsUncertain() );
		$this->assertFalse( $d->getQualification()->dayIsUncertain() );
	}

	public function testShouldProvideApproximateInfo(): void {
		$q = new Qualification( Qualification::UNDEFINED, Qualification::APPROXIMATE, Qualification::UNDEFINED );
		$d = new ExtDate( null, null, null, $q );

		$this->assertTrue( $d->isApproximate() );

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

	#[DataProvider( 'dateWithoutYearProvider' )]
	public function testDateWithoutYearNumberIsInYearZeroOnlyWithoutMonthOrDayNumber(
		?int $month,
		?int $day,
		?int $year
	): void {
		$this->assertSame( $year, ( new ExtDate( null, $month, $day ) )->getYear() );
	}

	/**
	 * @return iterable<array{?int, ?int, ?int}>
	 */
	public static function dateWithoutYearProvider(): iterable {
		yield 'no month or day' => [ null, null, 0 ];
		yield 'month' => [ 12, null, null ];
		yield 'day' => [ null, 25, null ];
	}

	#[DataProvider( 'dateNumbersProvider' )]
	public function testDateBuiltFromNumbersHasTheirDigitsWithTwoDigitMonthAndDay(
		int $year,
		?int $month,
		?int $day,
		UnspecifiedDigit $digits
	): void {
		$this->assertEquals( $digits, ( new ExtDate( $year, $month, $day ) )->getUnspecifiedDigit() );
	}

	/**
	 * @return iterable<array{int, ?int, ?int, UnspecifiedDigit}>
	 */
	public static function dateNumbersProvider(): iterable {
		yield 'year' => [ 1985, null, null, new UnspecifiedDigit( '1985' ) ];
		yield 'day' => [ 1985, 4, 2, new UnspecifiedDigit( '1985', '04', '02' ) ];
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

	/**
	 * @return array<array{ExtDate, int, string}>
	 */
	public static function datePrecisionProvider(): array {
		return [
			[ new ExtDate( 2000 ), ExtDate::PRECISION_YEAR, 'year' ],
			[ new ExtDate( 2001, 02 ), ExtDate::PRECISION_MONTH, 'month' ],
			[ new ExtDate( 2001, 2, 24 ), ExtDate::PRECISION_DAY, 'day' ],
			[ new ExtDate(), ExtDate::PRECISION_YEAR, 'year' ],
		];
	}

	/**
	 * @return array<array{ExtDate, string}>
	 */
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
			[
				new ExtDate( 0, 12, null, null, new UnspecifiedDigit( 'XXXX', '12' ) ),
				''
			],
		];
	}

	#[DataProvider( 'uniformQualificationProvider' )]
	public function testIsUniformlyQualified( ExtDate $date ): void {
		$this->assertTrue( $date->isUniformlyQualified() );
	}

	/**
	 * @return iterable<array{ExtDate}>
	 */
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

	/**
	 * @return iterable<array{ExtDate}>
	 */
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
