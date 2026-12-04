<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Functional\Level1;

use EDTF\Model\ExtDate;
use EDTF\Model\UnspecifiedDigit;
use EDTF\Tests\Unit\FactoryTrait;
use EDTF\Tests\UtcTimestamp;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @package EDTF\Tests\Functional
 */
#[CoversClass( ExtDate::class )]
#[CoversClass( UnspecifiedDigit::class )]
class UnspecifiedDigitTest extends TestCase {

	use FactoryTrait;

	#[DataProvider( 'unspecifiedYear' )]
	public function testWithUnspecifiedYear( string $input, int $expectedYear, int $expectedMin, int $expectedMax ): void {
		$d = $this->createExtDate( $input );
		$this->assertTrue( $d->unspecified() );
		$this->assertTrue( $d->unspecified( 'year' ) );
		$this->assertFalse( $d->unspecified( 'month' ) );
		$this->assertFalse( $d->unspecified( 'day' ) );
		$this->assertSame( $expectedYear, $d->getYear() );

		$this->assertSame( $expectedMin, $d->getMin() );
		$this->assertSame( $expectedMax, $d->getMax() );
	}

	public function testWithUnspecifiedMonth(): void {
		$d = $this->createExtDate( '2004-XX' );
		$this->assertTrue( $d->unspecified() );
		$this->assertFalse( $d->unspecified( 'year' ) );
		$this->assertTrue( $d->unspecified( 'month' ) );

		$this->assertSame( 2004, $d->getYear() );
		$this->assertNull( $d->getMonth() );

		$expectedMin = UtcTimestamp::of( '2004-01-01' );
		$this->assertSame( $expectedMin, $d->getMin() );

		$expectedMax = UtcTimestamp::of( '2004-12-31T23:59:59' );
		$this->assertSame( $expectedMax, $d->getMax() );
	}

	#[DataProvider( 'unspecifiedDay' )]
	public function testWithUnspecifiedDay( string $input, int $expectedYear, int $expectedMonth, ?int $expectedDay, int $expectedMin, int $expectedMax ): void {
		$d = $this->createExtDate( $input );
		$this->assertTrue( $d->unspecified() );
		$this->assertFalse( $d->unspecified( 'year' ) );
		$this->assertFalse( $d->unspecified( 'month' ) );
		$this->assertTrue( $d->unspecified( 'day' ) );

		$this->assertSame( $expectedYear, $d->getYear() );
		$this->assertSame( $expectedMonth, $d->getMonth() );
		$this->assertSame( $expectedDay, $d->getDay() );

		$this->assertSame( $expectedMin, $d->getMin() );
		$this->assertSame( $expectedMax, $d->getMax() );
	}

	public function testWithUnspecifiedMonthAndDay(): void {
		$d = $this->createExtDate( '1985-XX-XX' );

		$this->assertTrue( $d->unspecified() );
		$this->assertFalse( $d->unspecified( 'year' ) );
		$this->assertTrue( $d->unspecified( 'month' ) );
		$this->assertTrue( $d->unspecified( 'day' ) );

		$this->assertSame( 1985, $d->getYear() );
		$this->assertNull( $d->getMonth() );
		$this->assertNull( $d->getDay() );

		$expectedMin = UtcTimestamp::of( '1985-01-01' );
		$this->assertSame( $expectedMin, $d->getMin() );

		$expectedMax = UtcTimestamp::of( '1985-12-31T23:59:59' );
		$this->assertSame( $expectedMax, $d->getMax() );
	}

	// TODO: check more cases

	/**
	 * @return array<array{string, int, int, int}>
	 */
	public static function unspecifiedYear(): array {
		return [
			[
				'201X',
				2010,
				UtcTimestamp::of( '2010-01-01' ),
				UtcTimestamp::of( '2019-12-31T23:59:59' )
			],
			[
				'21XX',
				2100,
				UtcTimestamp::of( '2100-01-01' ),
				UtcTimestamp::of( '2199-12-31T23:59:59' )
			],
			[
				'1XXX',
				1000,
				UtcTimestamp::of( '1000-01-01' ),
				UtcTimestamp::of( '1999-12-31T23:59:59' )
			]
		];
	}

	/**
	 * @return array<array{string, int, int, int|null, int, int}>
	 */
	public static function unspecifiedDay(): array {
		return [
			[
				'1985-04-XX',
				1985,
				4,
				null,
				UtcTimestamp::of( '1985-04-01' ),
				UtcTimestamp::of( '1985-04-30T23:59:59' )
			],
			[
				'1985-02-1X',
				1985,
				2,
				10,
				UtcTimestamp::of( '1985-02-10' ),
				UtcTimestamp::of( '1985-02-19T23:59:59' )
			],
			[
				'1985-02-2X',
				1985,
				2,
				20,
				UtcTimestamp::of( '1985-02-20' ),
				UtcTimestamp::of( '1985-02-28T23:59:59' )
			],
			[
				'2010-01-3X',
				2010,
				1,
				30,
				UtcTimestamp::of( '2010-01-30' ),
				UtcTimestamp::of( '2010-01-31T23:59:59' )
			],
			[
				'1700-05-0X',
				1700,
				5,
				null,
				UtcTimestamp::of( '1700-05-01' ),
				UtcTimestamp::of( '1700-05-09T23:59:59' )
			],
			[
				'1700-02-0X',
				1700,
				2,
				null,
				UtcTimestamp::of( '1700-02-01' ),
				UtcTimestamp::of( '1700-02-09T23:59:59' )
			]
		];
	}
}