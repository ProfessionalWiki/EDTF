<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\Model;

use EDTF\Model\ExtDate;
use EDTF\Model\ExtDateTime;
use EDTF\Tests\Unit\FactoryTrait;
use EDTF\Tests\UtcTimestamp;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @package EDTF\Tests\Unit
 */
#[CoversClass( ExtDateTime::class )]
class ExtDateTimeTest extends TestCase {

	use FactoryTrait;

	public function testCreate(): void {
		$dt = new ExtDateTime( new ExtDate( 2010, 10, 1 ), 1, 1, 1 );

		$this->assertSame( 2010, $dt->getYear() );
		$this->assertSame( 10, $dt->getMonth() );
		$this->assertSame( 1, $dt->getDay() );
		$this->assertSame( 1, $dt->getHour() );
		$this->assertSame( 1, $dt->getMinute() );
		$this->assertSame( 1, $dt->getSecond() );
	}

	public function testAcceptsDateInYearZero(): void {
		$this->assertSame( 0, ( new ExtDateTime( new ExtDate( 0, 1, 1 ), 0, 0, 0 ) )->getYear() );
	}

	#[DataProvider( 'incompleteDateProvider' )]
	public function testRejectsDateWithoutYearMonthOrDay( ExtDate $date ): void {
		$this->expectException( InvalidArgumentException::class );
		new ExtDateTime( $date, 12, 0, 0 );
	}

	/**
	 * @return iterable<array{ExtDate}>
	 */
	public static function incompleteDateProvider(): iterable {
		yield 'year only' => [ new ExtDate( 1985 ) ];
		yield 'no day' => [ new ExtDate( 1985, 4 ) ];
		yield 'no month' => [ new ExtDate( 1985, null, 12 ) ];
		yield 'no year' => [ new ExtDate( null, 4, 12 ) ];
	}

	public function testNoTimeZoneResultsInNullOffset(): void {
		$date = $this->createExtDateTime( "2001-02-03T09:30:01" );

		$this->assertSame( 2001, $date->getYear() );
		$this->assertSame( 2, $date->getMonth() );
		$this->assertSame( 3, $date->getDay() );
		$this->assertSame( 9, $date->getHour() );
		$this->assertSame( 30, $date->getMinute() );
		$this->assertSame( 1, $date->getSecond() );
		$this->assertNull( $date->getTimezoneOffset() );
	}

	public function testWithZSuffixResultsInUTC(): void {
		$date = $this->createExtDateTime( "2004-01-01T10:10:10Z" );

		$this->assertSame( 2004, $date->getYear() );
		$this->assertSame( 1, $date->getMonth() );
		$this->assertSame( 1, $date->getDay() );
		$this->assertSame( 10, $date->getHour() );
		$this->assertSame( 10, $date->getMinute() );
		$this->assertSame( 10, $date->getSecond() );
		$this->assertSame( 0, $date->getTimezoneOffset() );
	}

	public function testWithSpesificTimezone(): void {
		$date = $this->createExtDateTime( '2004-01-01T10:10:10+05:00' );

		$this->assertSame( 2004, $date->getYear() );
		$this->assertSame( 1, $date->getMonth() );
		$this->assertSame( 1, $date->getDay() );
		$this->assertSame( 10, $date->getHour() );
		$this->assertSame( 10, $date->getMinute() );
		$this->assertSame( 10, $date->getSecond() );
		$this->assertSame( 300, $date->getTimezoneOffset() );
	}

	#[DataProvider( 'boundsProvider' )]
	public function testBoundsAreThoseOfItsDayInItsTimeZone( string $edtf, string $firstSecond, string $lastSecond ): void {
		$this->assertHasBounds( $firstSecond, $lastSecond, $this->createExtDateTime( $edtf ) );
	}

	/**
	 * @return iterable<array{string, string, string}>
	 */
	public static function boundsProvider(): iterable {
		yield 'behind UTC' => [ '2004-01-01T23:20:30-05:00', '2004-01-01T05:00:00', '2004-01-02T04:59:59' ];
		yield 'ahead of UTC by hours and minutes' => [
			'2004-01-01T23:20:30+05:30',
			'2003-12-31T18:30:00',
			'2004-01-01T18:29:59'
		];
		yield 'UTC' => [ '2004-01-01T23:20:30Z', '2004-01-01T00:00:00', '2004-01-01T23:59:59' ];
	}

	public function testLocalTimeHasTheBoundsOfItsDayInUtc(): void {
		$this->assertHasBounds(
			'2004-01-01T00:00:00',
			'2004-01-01T23:59:59',
			$this->createExtDateTime( '2004-01-01T23:20:30' )
		);
	}

	#[DataProvider( 'dayBeyondTheIntRangeProvider' )]
	public function testDayBeyondTheIntRangeHasTheLimitOfTheRangeAsBothBoundsWhateverTheOffset(
		int $year,
		string $offsetSign,
		int $limit
	): void {
		$dateTime = new ExtDateTime( new ExtDate( $year, 6, 15 ), 12, 0, 0, $offsetSign, 5 );

		$this->assertSame( [ $limit, $limit ], [ $dateTime->getMin(), $dateTime->getMax() ] );
	}

	/**
	 * @return iterable<array{int, string, int}>
	 */
	public static function dayBeyondTheIntRangeProvider(): iterable {
		yield 'before the range, behind UTC' => [ -PHP_INT_MAX, '-', PHP_INT_MIN ];
		yield 'after the range, ahead of UTC' => [ PHP_INT_MAX, '+', PHP_INT_MAX ];
	}

	public function testBoundThatTheOffsetMovesPastTheIntRangeIsTheLimitOfTheRange(): void {
		$lastDayInTheRange = new ExtDateTime( new ExtDate( 292277026596, 12, 3 ), 12, 0, 0, '-', 16 );
		$firstDayInTheRange = new ExtDateTime( new ExtDate( -292277022657, 1, 28 ), 12, 0, 0, '+', 16 );

		$this->assertSame(
			[ PHP_INT_MAX, PHP_INT_MIN ],
			[ $lastDayInTheRange->getMax(), $firstDayInTheRange->getMin() ]
		);
	}

	private function assertHasBounds( string $firstSecond, string $lastSecond, ExtDateTime $dateTime ): void {
		$this->assertSame(
			[ UtcTimestamp::of( $firstSecond ), UtcTimestamp::of( $lastSecond ) ],
			[ $dateTime->getMin(), $dateTime->getMax() ]
		);
	}

	#[DataProvider( 'iso8601Provider' )]
	public function testIso8601WritesTheGivenDateTimeAndOffset( string $edtf, string $expectedIso8601 ): void {
		$this->assertSame( $expectedIso8601, $this->createExtDateTime( $edtf )->iso8601() );
	}

	/**
	 * @return iterable<array{string, string}>
	 */
	public static function iso8601Provider(): iterable {
		yield 'afternoon' => [ '1985-04-12T23:20:30', '1985-04-12T23:20:30' ];
		yield 'midnight' => [ '1985-04-12T00:00:00', '1985-04-12T00:00:00' ];

		yield 'UTC' => [ '2004-01-01T10:10:10Z', '2004-01-01T10:10:10+00:00' ];
		yield 'offset in hours only' => [ '1985-04-12T23:20:30-04', '1985-04-12T23:20:30-04:00' ];
		yield 'negative offset under an hour' => [ '1985-04-12T23:20:30-00:30', '1985-04-12T23:20:30-00:30' ];

		yield 'negative year with offset' => [ '-0045-04-12T13:00:00+05', '-0045-04-12T13:00:00+05:00' ];
	}

	#[DataProvider( 'defaultTimeZoneIndependenceProvider' )]
	public function testIso8601DoesNotDependOnDefaultTimeZone( string $edtf, string $expectedIso8601 ): void {
		$this->assertSame( $expectedIso8601, $this->iso8601WithDefaultTimeZone( $edtf, 'Europe/Berlin' ) );
	}

	/**
	 * @return iterable<array{string, string}>
	 */
	public static function defaultTimeZoneIndependenceProvider(): iterable {
		yield 'offset' => [ '1985-04-12T23:20:30+04:30', '1985-04-12T23:20:30+04:30' ];
		yield 'local time skipped by a daylight saving change' => [ '1985-03-31T02:30:00', '1985-03-31T02:30:00' ];
	}

	private function iso8601WithDefaultTimeZone( string $edtf, string $timeZone ): string {
		$originalTimeZone = date_default_timezone_get();
		date_default_timezone_set( $timeZone );

		try {
			return $this->createExtDateTime( $edtf )->iso8601();
		} finally {
			date_default_timezone_set( $originalTimeZone );
		}
	}
}
