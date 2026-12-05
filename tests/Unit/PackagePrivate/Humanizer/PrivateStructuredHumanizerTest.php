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
use PHPUnit\Framework\TestCase;

#[CoversClass( PrivateStructuredHumanizer::class )]
#[CoversClass( HumanizationResult::class )]
class PrivateStructuredHumanizerTest extends TestCase {

	private const MESSAGES = [
		'edtf-season-and-year' => '$1 $2',
		'edtf-spring' => 'spring',
		'edtf-autumn' => 'autumn',
		'edtf-full-date' => '$2 $3, $1',
		'edtf-february' => 'february',
		'edtf-all-of-these' => 'all of these:',
		'edtf-one-of-these' => 'one of these:',
		'edtf-inline-all-of-these' => 'all of these: $1',
		'edtf-inline-one-of-these' => 'one of these: $1',
		'edtf-both-dates' => '$1 and $2',
		'edtf-one-of-two-dates' => '$1 or $2',
		'edtf-season-or-later' => '$1 or a later season',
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
				'February 14th, 2021',
				'February 15th, 2021',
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
				'February 14th, 2021',
				'February 15th, 2021',
			],
			$result->getStructuredHumanization()
		);
	}

	public function testSetOfOneOpenEndStartsWithACapital(): void {
		$this->assertHumanizedToSingleMessage(
			'Spring 2021 or a later season',
			$this->humanize( EdtfFactory::newParser()->parse( '[2021-21..]' )->getEdtfValue() )
		);
	}
}
