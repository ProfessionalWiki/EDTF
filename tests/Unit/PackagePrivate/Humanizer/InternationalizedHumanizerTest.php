<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate\Humanizer;

use EDTF\EdtfFactory;
use EDTF\EdtfValue;
use EDTF\Humanizer;
use EDTF\Model\ExtDate;
use EDTF\Model\ExtDateTime;
use EDTF\Model\Interval;
use EDTF\Model\IntervalSide;
use EDTF\Model\Qualification;
use EDTF\Model\Season;
use EDTF\Model\UnspecifiedDigit;
use EDTF\PackagePrivate\Humanizer\HumanizerFactory;
use EDTF\PackagePrivate\Humanizer\Internationalization\Capitalizer;
use EDTF\PackagePrivate\Humanizer\InternationalizedHumanizer;
use EDTF\PackagePrivate\Humanizer\Strategy\EnglishStrategy;
use EDTF\Tests\TestDoubles\MessageBuilderSpy;
use Generator;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( InternationalizedHumanizer::class )]
class InternationalizedHumanizerTest extends TestCase {

	private MessageBuilderSpy $messageBuilderSpy;

	private InternationalizedHumanizer $humanizer;

	#[Override]
	protected function setUp(): void {
		parent::setUp();
		$this->messageBuilderSpy = new MessageBuilderSpy();
		$this->humanizer = new InternationalizedHumanizer(
			$this->messageBuilderSpy,
			new EnglishStrategy(),
			new Capitalizer( 'en' )
		);
	}

	#[DataProvider( 'seasonProvider' )]
	public function testSeasons( string $expected, Season $season ): void {
		$this->assertHumanizes( $expected, $season );
	}

	public function testDayRangeOfKnownMonthGetsTheFirstAndLastDayAsSeparateArguments(): void {
		$this->humanizer->humanize( EdtfFactory::newParser()->parse( '1985-04-0X' )->getEdtfValue() );

		$this->assertContains(
			[ 'edtf-full-date-with-day-range', '1985', 'edtf-april', '1st', '9th' ],
			$this->messageBuilderSpy->getBuildMessageCalls()
		);
	}

	public function testDayRangeOfUnknownMonthGetsTheFirstAndLastDayAsSeparateArguments(): void {
		$this->humanizer->humanize( EdtfFactory::newParser()->parse( '1985-XX-1X' )->getEdtfValue() );

		$this->assertContains(
			[ 'edtf-day-range-and-year', '10th', '19th', '1985' ],
			$this->messageBuilderSpy->getBuildMessageCalls()
		);
	}

	public function testDaysWithUnspecifiedFirstDigitOfUnknownMonthAreWordedByTheirOwnMessage(): void {
		$this->humanizer->humanize( EdtfFactory::newParser()->parse( '1985-XX-X1' )->getEdtfValue() );

		$this->assertContains(
			'edtf-one-of-days-and-year',
			array_column( $this->messageBuilderSpy->getBuildMessageCalls(), 0 )
		);
	}

	public function testDaysOfTwoGroupsOfMonthsGetEachGroupAsSeparateArguments(): void {
		$this->humanizer->humanize( EdtfFactory::newParser()->parse( '1985-X1-3X' )->getEdtfValue() );

		$this->assertContains(
			[ 'edtf-day-of-two-month-groups-and-year', 'edtf-day-range', 'edtf-january', '30th', 'edtf-november', '1985' ],
			$this->messageBuilderSpy->getBuildMessageCalls()
		);
	}

	public function testYearWithUnspecifiedCenturyIsWordedByItsOwnMessage(): void {
		$this->humanizer->humanize( new ExtDate( 1900, null, null, null, new UnspecifiedDigit( '19XX' ) ) );

		$this->assertBuilderCalledOnceWith( 'edtf-year-in-century', [ '1900' ] );
	}

	public function testYearWithMoreUnspecifiedLastDigitsThanAMillenniumIsWordedWithoutAPeriod(): void {
		$this->humanizer->humanize( new ExtDate( 10000, null, null, null, new UnspecifiedDigit( '1XXXX' ) ) );

		$this->assertBuilderCalledOnceWith( 'edtf-year-with-unspecified-last-digits', [ '10000' ] );
	}

	public function testYearWithUnspecifiedLastDigitsInsideADateIsWordedByItsOwnMessage(): void {
		$this->humanizer->humanize( new ExtDate( 1980, 5, null, null, new UnspecifiedDigit( '198X', '05' ) ) );

		$this->assertContains(
			[ 'edtf-year-with-unspecified-last-digits', '1980' ],
			$this->messageBuilderSpy->getBuildMessageCalls()
		);
	}

	public function testWordForAYearBefore1000WrapsItsUnspecifiedLastDigits(): void {
		$this->humanizer->humanize( EdtfFactory::newParser()->parse( '098X-05' )->getEdtfValue() );

		$this->assertContains(
			[ 'edtf-year-short', 'edtf-year-with-unspecified-last-digits' ],
			$this->messageBuilderSpy->getBuildMessageCalls()
		);
	}

	public function testYearWithSignificantDigitsIsWordedByItsOwnMessage(): void {
		$this->humanizer->humanize( EdtfFactory::newParser()->parse( '1950S2' )->getEdtfValue() );

		$this->assertBuilderCalledOnceWith( 'edtf-year-with-significant-digits', [ '1900', '1999', '1950' ] );
	}

	public function testSetIsNotHumanized(): void {
		$set = EdtfFactory::newParser()->parse( '{1985,1990}' )->getEdtfValue();

		$this->assertSame( '', $this->humanizer->humanize( $set ) );
	}

	public function testIntervalKeepsTheCaseOfEachLetterAfterTheFirst(): void {
		$humanizer = $this->newHumanizerWithMessages( [
			'edtf-interval-normal' => 'von $1 bis $2',
			'edtf-april' => 'April',
			'edtf-may' => 'Mai',
			'edtf-maybe' => 'vielleicht $1',
		] );

		$this->assertSame(
			'Von April 1985 bis vielleicht Mai 1986',
			$humanizer->humanize( EdtfFactory::newParser()->parse( '1985-04/1986-05?' )->getEdtfValue() )
		);
	}

	/**
	 * @param array<string, string> $messages
	 */
	private function newHumanizerWithMessages( array $messages ): Humanizer {
		return ( new HumanizerFactory( [ 'de' => $messages ] ) )->newHumanizer();
	}

	private function assertHumanizes( string $expected, EdtfValue $input ): void {
		$this->assertSame(
			$expected,
			EdtfFactory::newStructuredHumanizerForLanguage( 'en' )->humanize( $input )->getSimpleHumanization()
		);
	}

	public static function seasonProvider(): Generator {
		yield [ 'Spring 2001', new Season( 2001, 21 ) ];
		yield [ 'Summer 1234', new Season( 1234, 22 ) ];
		yield [ 'Autumn 10000', new Season( 10000, 23 ) ];
		yield [ 'Winter 42', new Season( 42, 24 ) ];
		yield [ 'Winter 1 BCE', new Season( 0, 24 ) ];
		yield [ 'First quarter 2001', new Season( 2001, 33 ) ];
		yield [ 'Second quadrimester 2001', new Season( 2001, 38 ) ];
		yield [ 'Second semester 2001', new Season( 2001, 41 ) ];
		yield [ 'Autumn (Southern Hemisphere) 2001', new Season( 2001, 31 ) ];
	}

	#[DataProvider( 'simpleDateProvider' )]
	public function testSimpleDates( string $expected, ExtDate $date ): void {
		$this->assertHumanizes( $expected, $date );
	}

	public static function simpleDateProvider(): Generator {
		yield [ 'January 1st, 2021', new ExtDate( 2021, 1, 1 ) ];
		yield [ 'February 9th, 2021', new ExtDate( 2021, 2, 9 ) ];
		yield [ 'March 13th, 2021', new ExtDate( 2021, 3, 13 ) ];
		yield [ 'April 14th, 2021', new ExtDate( 2021, 4, 14 ) ];
		yield [ 'May 15th, 2021', new ExtDate( 2021, 5, 15 ) ];
		yield [ 'June 16th, 2021', new ExtDate( 2021, 6, 16 ) ];
		yield [ 'July 17th, 2021', new ExtDate( 2021, 7, 17 ) ];
		yield [ 'August 18th, 2021', new ExtDate( 2021, 8, 18 ) ];
		yield [ 'September 19th, 2021', new ExtDate( 2021, 9, 19 ) ];
		yield [ 'October 20th, 2021', new ExtDate( 2021, 10, 20 ) ];
		yield [ 'November 21st, 2021', new ExtDate( 2021, 11, 21 ) ];
		yield [ 'December 30th, 2021', new ExtDate( 2021, 12, 30 ) ];

		yield [ 'January 2021', new ExtDate( 2021, 1 ) ];
		yield [ 'February 2021', new ExtDate( 2021, 2 ) ];

		yield [ '2021', new ExtDate( 2021 ) ];

		yield [ 'August', new ExtDate( null, 8 ) ];
		yield [ 'January', new ExtDate( null, 1 ) ];

		yield [ 'August 22nd', new ExtDate( null, 8, 22 ) ];
		yield [ 'January 3rd', new ExtDate( null, 1, 3 ) ];

		yield [ '3rd of unknown month, 2021', new ExtDate( 2021, null, 3 ) ];
		yield [ '22nd of unknown month, 2021', new ExtDate( 2021, null, 22 ) ];
	}

	public function testSimpleDate(): void {
		$date = new ExtDate( 2021, 4, 3 );
		$this->humanizer->humanize( $date );
		$this->assertBuilderWasCalledWith( 'edtf-full-date' );
		$this->assertBuilderWasCalledWith( 'edtf-april' );
	}

	public function testNormalInterval(): void {
		$interval = new Interval(
			IntervalSide::newFromDate( new ExtDate( 1987 ) ),
			IntervalSide::newFromDate( new ExtDate( 2020 ) )
		);

		$this->humanizer->humanize( $interval );
		$this->assertBuilderCalledOnceWith( 'edtf-interval-normal', [ '1987', '2020' ] );
	}

	public function testIntervalOpenEnd(): void {
		$interval = new Interval(
			IntervalSide::newFromDate( new ExtDate( 1987 ) ),
			IntervalSide::newOpenInterval()
		);

		$this->humanizer->humanize( $interval );
		$this->assertBuilderCalledOnceWith( 'edtf-interval-open-end', [ '1987' ] );
	}

	public function testIntervalOpenStart(): void {
		$interval = new Interval(
			IntervalSide::newOpenInterval(),
			IntervalSide::newFromDate( new ExtDate( 2020 ) )
		);

		$this->humanizer->humanize( $interval );
		$this->assertBuilderCalledOnceWith( 'edtf-interval-open-start', [ '2020' ] );
	}

	public function testIntervalUnknownEnd(): void {
		$interval = new Interval(
			IntervalSide::newFromDate( new ExtDate( 1987 ) ),
			IntervalSide::newUnknownInterval()
		);

		$this->humanizer->humanize( $interval );
		$this->assertBuilderCalledOnceWith( 'edtf-interval-unknown-end', [ '1987' ] );
	}

	public function testIntervalUnknownStart(): void {
		$interval = new Interval(
			IntervalSide::newUnknownInterval(),
			IntervalSide::newFromDate( new ExtDate( 2001 ) )
		);

		$this->humanizer->humanize( $interval );
		$this->assertBuilderCalledOnceWith( 'edtf-interval-unknown-start', [ '2001' ] );
	}

	public function testTimezoneLocalTime(): void {
		$dateTime = new ExtDateTime( new ExtDate( 1987, 8, 12 ), 12, 24, 45 );

		$this->humanizer->humanize( $dateTime );
		$this->assertBuilderWasCalledWith( 'edtf-local-time' );
		$this->assertBuilderWasCalledWith( 'edtf-august' );
	}

	public function testYearCirca(): void {
		$yearCirca = new ExtDate( 1987, null, null, new Qualification( Qualification::APPROXIMATE, Qualification::UNDEFINED, Qualification::UNDEFINED ) );
		$this->humanizer->humanize( $yearCirca );
		$this->assertBuilderWasCalledWith( 'edtf-circa' );
	}

	public function testFullDateCirca(): void {
		$dateCirca = new ExtDate( 1654, 12, 12, new Qualification( Qualification::UNDEFINED, Qualification::UNDEFINED, Qualification::APPROXIMATE ) );
		$this->humanizer->humanize( $dateCirca );
		$this->assertBuilderWasCalledWith( 'edtf-december' );
		$this->assertBuilderWasCalledWith( 'edtf-day' );
		$this->assertBuilderWasCalledWith( 'edtf-parts-approximate' );
		$this->assertBuilderWasCalledWith( 'edtf-full-date' );
	}

	public function testUncertain(): void {
		$uncertainDate = new ExtDate( 1800, 5, 29, new Qualification( Qualification::UNDEFINED, Qualification::UNDEFINED, Qualification::UNCERTAIN ) );
		$this->humanizer->humanize( $uncertainDate );
		$this->assertBuilderWasCalledWith( 'edtf-parts-uncertain' );
		$this->assertBuilderWasCalledWith( 'edtf-day' );
		$this->assertBuilderWasCalledWith( 'edtf-may' );
		$this->assertBuilderWasCalledWith( 'edtf-full-date' );
	}

	public function testUncertainAndApproximate(): void {
		$uncertainDate = new ExtDate(
			1700, 4, 29, new Qualification( Qualification::UNDEFINED, Qualification::UNDEFINED, Qualification::UNCERTAIN_AND_APPROXIMATE )
		);
		$this->humanizer->humanize( $uncertainDate );
		$this->assertBuilderWasCalledWith( 'edtf-day' );
		$this->assertBuilderWasCalledWith( 'edtf-parts-uncertain-and-approximate' );
		$this->assertBuilderWasCalledWith( 'edtf-april' );
		$this->assertBuilderWasCalledWith( 'edtf-full-date' );
	}

	/**
	 * @param string[]|null $expectedArguments
	 */
	private function assertBuilderCalledOnceWith( string $messageKey, ?array $expectedArguments = null ): void {
		$this->assertCount( 1, $this->messageBuilderSpy->getBuildMessageCalls() );
		$this->assertEquals(
			array_merge( [ $messageKey ], $expectedArguments ?? [] ),
			$this->messageBuilderSpy->getBuildMessageCalls()[0]
		);
	}

	private function assertBuilderWasCalledWith( string $messageKey ): void {
		$allMessageKeys = array_merge( ...$this->messageBuilderSpy->getBuildMessageCalls() );

		$this->assertContainsEquals(
			$messageKey,
			$allMessageKeys,
			"Message builder was called with " . implode( ', ', $allMessageKeys )
		);
	}

}
