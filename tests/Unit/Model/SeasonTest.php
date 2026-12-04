<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\Model;

use Carbon\Carbon;
use EDTF\Model\Season;
use EDTF\PackagePrivate\SaneParser;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @package EDTF\Tests\Unit
 */
#[CoversClass( Season::class )]
class SeasonTest extends TestCase {

	public function testCreate(): void {
		// Quarter 1
		$season = new Season( 2010, 33 );
		$this->assertSame( 2010, $season->getYear() );
		$this->assertSame( 33, $season->getSeason() );
		$this->assertSame( 1, $season->getStartMonth() );
		$this->assertSame( 3, $season->getEndMonth() );
		$this->assertSame( 2010, $season->getStartYear() );
		$this->assertSame( 2010, $season->getEndYear() );

		// Winter spanning into next year.
		$season = new Season( 1937, 24 );
		$this->assertSame( 1937, $season->getYear() );
		$this->assertSame( 24, $season->getSeason() );
		$this->assertSame( 12, $season->getStartMonth() );
		$this->assertSame( 2, $season->getEndMonth() );
		$this->assertSame( 1937, $season->getStartYear() );
		$this->assertSame( 1938, $season->getEndYear() );
	}

	/**
	 * @param int[] $expectedMonths
	 */
	#[DataProvider( 'monthsProvider' )]
	public function testSeasonListsItsMonthsInOrder( int $season, array $expectedMonths ): void {
		$this->assertSame( $expectedMonths, ( new Season( 2010, $season ) )->getMonths() );
	}

	public static function monthsProvider(): Generator {
		yield 'Spring' => [ 21, [ 3, 4, 5 ] ];
		yield 'Summer' => [ 22, [ 6, 7, 8 ] ];
		yield 'Autumn' => [ 23, [ 9, 10, 11 ] ];
		yield 'Winter' => [ 24, [ 12, 1, 2 ] ];
		yield 'Spring (Northern Hemisphere)' => [ 25, [ 3, 4, 5 ] ];
		yield 'Summer (Northern Hemisphere)' => [ 26, [ 6, 7, 8 ] ];
		yield 'Autumn (Northern Hemisphere)' => [ 27, [ 9, 10, 11 ] ];
		yield 'Winter (Northern Hemisphere)' => [ 28, [ 12, 1, 2 ] ];
		yield 'Spring (Southern Hemisphere)' => [ 29, [ 9, 10, 11 ] ];
		yield 'Summer (Southern Hemisphere)' => [ 30, [ 12, 1, 2 ] ];
		yield 'Autumn (Southern Hemisphere)' => [ 31, [ 3, 4, 5 ] ];
		yield 'Winter (Southern Hemisphere)' => [ 32, [ 6, 7, 8 ] ];
		yield 'First quarter' => [ 33, [ 1, 2, 3 ] ];
		yield 'Second quarter' => [ 34, [ 4, 5, 6 ] ];
		yield 'Third quarter' => [ 35, [ 7, 8, 9 ] ];
		yield 'Fourth quarter' => [ 36, [ 10, 11, 12 ] ];
		yield 'First quadrimester' => [ 37, [ 1, 2, 3, 4 ] ];
		yield 'Second quadrimester' => [ 38, [ 5, 6, 7, 8 ] ];
		yield 'Third quadrimester' => [ 39, [ 9, 10, 11, 12 ] ];
		yield 'First semester' => [ 40, [ 1, 2, 3, 4, 5, 6 ] ];
		yield 'Second semester' => [ 41, [ 7, 8, 9, 10, 11, 12 ] ];
	}

	#[DataProvider( 'boundsProvider' )]
	public function testSeasonSpansItsMonths( string $edtf, string $expectedStart, string $expectedEnd ): void {
		$this->assertSeasonValues( $edtf, $expectedStart, $expectedEnd );
	}

	public static function boundsProvider(): Generator {
		yield 'Spring' => [ '2010-21', '2010-03-01', '2010-05-31' ];
		yield 'Summer' => [ '2010-22', '2010-06-01', '2010-08-31' ];
		yield 'Autumn' => [ '2010-23', '2010-09-01', '2010-11-30' ];
		yield 'Winter' => [ '2010-24', '2010-12-01', '2011-02-28' ];
		yield 'Spring (Northern Hemisphere)' => [ '2010-25', '2010-03-01', '2010-05-31' ];
		yield 'Summer (Northern Hemisphere)' => [ '2010-26', '2010-06-01', '2010-08-31' ];
		yield 'Autumn (Northern Hemisphere)' => [ '2010-27', '2010-09-01', '2010-11-30' ];
		yield 'Winter (Northern Hemisphere)' => [ '2010-28', '2010-12-01', '2011-02-28' ];
		yield 'Spring (Southern Hemisphere)' => [ '2010-29', '2010-09-01', '2010-11-30' ];
		yield 'Summer (Southern Hemisphere)' => [ '2010-30', '2010-12-01', '2011-02-28' ];
		yield 'Autumn (Southern Hemisphere)' => [ '2010-31', '2010-03-01', '2010-05-31' ];
		yield 'Winter (Southern Hemisphere)' => [ '2010-32', '2010-06-01', '2010-08-31' ];
		yield 'First quarter' => [ '2010-33', '2010-01-01', '2010-03-31' ];
		yield 'Second quarter' => [ '2010-34', '2010-04-01', '2010-06-30' ];
		yield 'Third quarter' => [ '2010-35', '2010-07-01', '2010-09-30' ];
		yield 'Fourth quarter' => [ '2010-36', '2010-10-01', '2010-12-31' ];
		yield 'First quadrimester' => [ '2010-37', '2010-01-01', '2010-04-30' ];
		yield 'Second quadrimester' => [ '2010-38', '2010-05-01', '2010-08-31' ];
		yield 'Third quadrimester' => [ '2010-39', '2010-09-01', '2010-12-31' ];
		yield 'First semester' => [ '2010-40', '2010-01-01', '2010-06-30' ];
		yield 'Second semester' => [ '2010-41', '2010-07-01', '2010-12-31' ];
	}

	public function testSeasonOfFullyUnspecifiedYearSpansEveryFourDigitYear(): void {
		$this->assertSeasonValues( 'XXXX-21', '0000-03-01', '9999-05-31' );
	}

	public function testWinterOfUnspecifiedCenturyEndsInTheNextCentury(): void {
		$this->assertSeasonValues( '19XX-24', '1900-12-01', '2000-02-29' );
	}

	public function testSeasonOfFullyUnspecifiedNegativeYearSpansEveryNegativeFourDigitYear(): void {
		$this->assertSeasonValues( '-XXXX-21', '-9999-03-01', '0000-05-31' );
	}

	public function testSeasonOfYearWithUnspecifiedLeadingDigitSpansEveryYearThatDigitAllows(): void {
		$this->assertSeasonValues( 'X024-21', '0024-03-01', '9024-05-31' );
	}

	private function assertSeasonValues( string $input, string $expectedStart, string $expectedEnd ): void {
		$season = ( new SaneParser() )->parse( $input )->getEdtfValue();
		$expectedStart = Carbon::parse( $expectedStart );
		$expectedEnd = Carbon::parse( $expectedEnd );

		$seasonStart = Carbon::createFromTimestamp( $season->getMin() );
		$seasonEnd = Carbon::createFromTimestamp( $season->getMax() );

		// Fetch max/min years from public methods.
		if ($season instanceof Season) {
			$seasonStartYearFromMethod = $season->getStartYear();
			$seasonEndYearFromMethod = $season->getEndYear();
			// start season validation
			$this->assertSame( $expectedStart->year, $seasonStartYearFromMethod);
			$this->assertSame( $expectedEnd->year, $seasonEndYearFromMethod);
		}

		$this->assertSame( $expectedStart->year, $seasonStart->year );
		$this->assertSame( $expectedStart->month, $seasonStart->month );
		$this->assertSame( $expectedStart->day, $seasonStart->day );

		$this->assertSame( $expectedEnd->year, $seasonEnd->year );
		$this->assertSame( $expectedEnd->month, $seasonEnd->month );
		$this->assertSame( $expectedEnd->day, $seasonEnd->day );
		// end season validation.
	}
}
