<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate\Humanizer;

use EDTF\EdtfFactory;
use EDTF\EdtfValue;
use EDTF\HumanizationResult;
use EDTF\Model\ExtDate;
use EDTF\Model\Season;
use EDTF\Model\Set;
use EDTF\PackagePrivate\Humanizer\HumanizerFactory;
use EDTF\PackagePrivate\Humanizer\PrivateStructuredHumanizer;
use EDTF\Tests\TestDoubles\NullEdtfValue;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( PrivateStructuredHumanizer::class )]
#[CoversClass( HumanizationResult::class )]
class PrivateStructuredHumanizerTest extends TestCase {

	private const MESSAGES = [
		'edtf-date-season' => '$1 $2',
		'edtf-spring' => 'spring',
		'edtf-autumn' => 'autumn',
		'edtf-date-day' => '$2 $3, $1',
		'edtf-february' => 'february',
		'edtf-all-of-these' => 'all of these:',
		'edtf-one-of-these' => 'one of these:',
		'edtf-inline-all-of-these' => 'all of these: $1',
		'edtf-inline-one-of-these' => 'one of these: $1',
		'edtf-both-dates' => '$1 and $2',
		'edtf-one-of-two-dates' => '$1 or $2',
		'edtf-season-or-later' => '$1 or a later season',
		'edtf-date-year' => '$1',
		'edtf-day-number' => '$1',
		'edtf-year-ce' => '$1 CE',
		'edtf-bc-year' => '$1 BCE',
		'edtf-set-range-all-year' => 'all years from $1 to $2',
		'edtf-year-or-later' => '$1 or a later year',
	];

	private function humanize( EdtfValue $edtf ): HumanizationResult {
		return ( new HumanizerFactory( [ 'en' => self::MESSAGES ] ) )->newStructuredHumanizer()->humanize( $edtf );
	}

	private function assertHumanizedToSingleMessage( string $expected, HumanizationResult $actual ): void {
		$this->assertSame(
			$expected,
			$actual->getSimpleHumanization()
		);

		$this->assertSame(
			[],
			$actual->getStructuredHumanization()
		);

		$this->assertSame(
			'',
			$actual->getContextMessage()
		);

		$this->assertTrue(
			$actual->wasHumanized()
		);

		$this->assertTrue(
			$actual->isOneMessage()
		);
	}

	public function testNotHumanized(): void {
		$result = $this->humanize( new NullEdtfValue() );

		$this->assertFalse( $result->wasHumanized() );
		$this->assertSame( '', $result->getSimpleHumanization() );
	}

	public function testNonSet(): void {
		$this->assertHumanizedToSingleMessage(
			'Spring 2021',
			$this->humanize( new Season( 2021, 21 ) )
		);
	}

	public function testAllValuesSetWithSingleMessage(): void {
		$set = new Set(
			[
				new Season( 2021, 21 ),
				new Season( 2021, 23 ),
				new Season( 2022, 21 )
			],
			true
		);

		$this->assertHumanizedToSingleMessage(
			'All of these: spring 2021, autumn 2021, spring 2022',
			$this->humanize( $set )
		);
	}

	public function testOneValueSetWithSingleMessage(): void {
		$set = new Set(
			[
				new Season( 2021, 21 ),
				new Season( 2021, 23 ),
				new Season( 2022, 21 )
			],
			false
		);

		$this->assertHumanizedToSingleMessage(
			'One of these: spring 2021, autumn 2021, spring 2022',
			$this->humanize( $set )
		);
	}

	public function testAllValuesSetWithTwoEdtf(): void {
		$set = new Set(
			[
				new Season( 2021, 21 ),
				new Season( 2021, 23 ),
			],
			true
		);

		$this->assertHumanizedToSingleMessage(
			'Spring 2021 and autumn 2021',
			$this->humanize( $set )
		);
	}

	public function testOneValueSetWithTwoEdtf(): void {
		$set = new Set(
			[
				new Season( 2021, 21 ),
				new Season( 2021, 23 ),
			],
			false
		);

		$this->assertHumanizedToSingleMessage(
			'Spring 2021 or autumn 2021',
			$this->humanize( $set )
		);
	}

	public function testAllValueSetsWithStructuredResult(): void {
		$set = new Set(
			[
				new ExtDate( 2021, 2, 14 ),
				new ExtDate( 2021, 2, 15 ),
			],
			true
		);

		$result = $this->humanize( $set );

		$this->assertTrue( $result->wasHumanized() );
		$this->assertFalse( $result->isOneMessage() );
		$this->assertSame( 'all of these:', $result->getContextMessage() );

		$this->assertSame(
			[
				'February 14, 2021',
				'February 15, 2021',
			],
			$result->getStructuredHumanization()
		);
	}

	public function testOneValueSetWithStructuredResult(): void {
		$set = new Set(
			[
				new ExtDate( 2021, 2, 14 ),
				new ExtDate( 2021, 2, 15 ),
			],
			false
		);

		$result = $this->humanize( $set );

		$this->assertTrue( $result->wasHumanized() );
		$this->assertFalse( $result->isOneMessage() );
		$this->assertSame( 'one of these:', $result->getContextMessage() );

		$this->assertSame(
			[
				'February 14, 2021',
				'February 15, 2021',
			],
			$result->getStructuredHumanization()
		);
	}

	#[DataProvider( 'setThatCrossesErasProvider' )]
	public function testYearsFromYear1OnOfASetThatCrossesErasReadWithTheirEra( string $edtf, string $humanization ): void {
		$this->assertHumanizedToSingleMessage(
			$humanization,
			$this->humanize( EdtfFactory::newParser()->parse( $edtf )->getEdtfValue() )
		);
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function setThatCrossesErasProvider(): iterable {
		yield 'dates' => [ '[-0044,0014]', '45 BCE or 14 CE' ];
		yield 'range' => [ '{-0001..0001}', 'All years from 2 BCE to 1 CE' ];
		yield 'open end' => [ '[-0044,0014..]', '45 BCE or 14 CE or a later year' ];
		yield 'range of one date' => [ '[-0044,0014..0014]', '45 BCE or 14 CE' ];
	}

	public function testSetOfOneOpenEndStartsWithACapital(): void {
		$this->assertHumanizedToSingleMessage(
			'Spring 2021 or a later season',
			$this->humanize( EdtfFactory::newParser()->parse( '[2021-21..]' )->getEdtfValue() )
		);
	}
}
